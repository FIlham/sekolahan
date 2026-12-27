<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
        // Tanpa callbacks uncompromised(): server sekolah bisa jadi tidak punya akses internet.
        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers()->symbols());

        // Satu sekolah biasanya berbagi satu IP, jadi batas ketat dihitung per email.
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(5)->by("login:{$email}|{$request->ip()}"),
                Limit::perMinute(60)->by("login-ip:{$request->ip()}"),
            ];
        });
    }
}
