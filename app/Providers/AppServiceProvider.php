<?php

namespace App\Providers;

use App\Mail\Transport\BrevoHttpTransport;
use App\Mail\Transport\GoogleScriptHttpTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', function () {
            return new BrevoHttpTransport((string) config('services.brevo.key', ''));
        });

        Mail::extend('gas', function () {
            return new GoogleScriptHttpTransport(
                (string) config('services.gas.url', ''),
                (string) config('services.gas.secret', '')
            );
        });
    }
}
