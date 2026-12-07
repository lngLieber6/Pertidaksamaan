<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailHudNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_with_hud_style(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke Akun Anda', false)
            ->assertSee('hud-shell', false)
            ->assertDontSee('2604750', false)
            ->assertDontSee('RL118', false);

        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Buat Akun Baru', false)
            ->assertSee('Daftar &amp; Kirim Link Verifikasi', false);
    }

    public function test_register_sends_custom_hud_verification_email_and_redirects_to_notice(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Galang Jihad',
            'email' => 'galang@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'galang@example.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());

        Notification::assertSentTo($user, VerifyEmailHudNotification::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);
            $html = view($mail->view, $mail->viewData)->render();

            $this->assertStringContainsString('Galang Jihad', $html);
            $this->assertStringContainsString('Verifikasi Alamat Email', $html);
            $this->assertStringContainsString('#030712', $html);
            $this->assertStringNotContainsString('2604750', $html);
            $this->assertStringNotContainsString('RL118', $html);

            return true;
        });
    }

    public function test_signed_verification_link_verifies_user_even_from_fresh_session(): void
    {
        $user = User::factory()->unverified()->create([
            'name' => 'Galang Jihad',
            'email' => 'galang@example.com',
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->get($signedUrl);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_login_unverified_user_redirects_to_verify_notice_and_verified_to_home(): void
    {
        $unverified = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->post('/login', [
            'email' => 'unverified@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('verification.notice'));

        $this->post('/logout')->assertRedirect(route('home'));

        $verified = User::factory()->create([
            'email' => 'verified@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->post('/login', [
            'email' => 'verified@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($verified);
    }

    public function test_brevo_https_transport_sends_verification_email_payload(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<msg-123>'], 201),
        ]);

        config([
            'mail.default' => 'brevo',
            'services.brevo.key' => 'xkeysib-test-key',
            'mail.from.address' => 'galangjihad88@gmail.com',
            'mail.from.name' => 'Pertidaksamaan & Harga Mutlak',
        ]);

        $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'penerima@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'xkeysib-test-key')
                && $request['sender']['email'] === 'galangjihad88@gmail.com'
                && $request['to'][0]['email'] === 'penerima@example.com'
                && str_contains($request['htmlContent'], 'Verifikasi Alamat Email');
        });
    }

    public function test_google_apps_script_https_transport_sends_verification_email(): void
    {
        Http::fake([
            'https://script.google.com/*' => Http::response(['ok' => true], 200),
        ]);

        config([
            'mail.default' => 'gas',
            'services.gas.url' => 'https://script.google.com/macros/s/demo-script/exec',
            'services.gas.secret' => 'rahasia-123',
            'mail.from.name' => 'Pertidaksamaan & Harga Mutlak',
        ]);

        $this->post('/register', [
            'name' => 'User GAS',
            'email' => 'tujuan@gmail.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://script.google.com/')
                && $request['secret'] === 'rahasia-123'
                && $request['to'] === 'tujuan@gmail.com'
                && str_contains($request['htmlBody'], 'Verifikasi Alamat Email');
        });
    }
}
