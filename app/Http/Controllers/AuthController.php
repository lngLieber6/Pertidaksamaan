<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('status', 'Silakan verifikasi alamat email Anda terlebih dahulu.');
        }

        return redirect()->intended(route('home'))
            ->with('status', "Selamat datang kembali, {$user->name}!");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Alamat email asli wajib diisi.',
            'email.email' => 'Gunakan format alamat email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'password' => $validated['password'],
        ]);

        Auth::login($user);

        $mailWarning = null;
        try {
            event(new Registered($user));
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email verifikasi saat registrasi', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
            $mailWarning = 'Akun berhasil dibuat, namun pengiriman email gagal. Pastikan konfigurasi SMTP email di server sudah benar lalu klik Kirim Ulang.';
        }

        $redirect = redirect()->route('verification.notice');

        return $mailWarning
            ? $redirect->with('mail_error', $mailWarning)
            : $redirect->with('status', 'Link verifikasi telah dikirim ke ' . $user->email . '.');
    }

    public function showVerifyNotice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        return view('auth.verify-email', [
            'user' => $request->user(),
        ]);
    }

    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        /** @var User|null $user */
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Tautan verifikasi email tidak valid.');
        }

        if (! Auth::check() || Auth::id() !== $user->id) {
            Auth::login($user);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect()->route('home')
            ->with('status', "Email berhasil diverifikasi! Selamat datang, {$user->name}.");
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            Log::error('Gagal mengirim ulang email verifikasi', [
                'email' => $request->user()->email,
                'error' => $e->getMessage(),
            ]);

            return back()->with('mail_error', 'Pengiriman ulang email gagal. Periksa konfigurasi SMTP server (MAIL_HOST / MAIL_USERNAME / MAIL_PASSWORD).');
        }

        return back()->with('status', 'Link verifikasi baru telah dikirim ke ' . $request->user()->email . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('status', 'Anda telah keluar dari akun.');
    }
}
