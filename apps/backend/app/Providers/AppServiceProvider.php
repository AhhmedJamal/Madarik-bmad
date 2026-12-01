<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('otp', function (Request $request) {
            $phone = preg_replace('/\s+/', '', (string) $request->input('phone', ''));
            $key = $phone !== '' ? "{$phone}|{$request->ip()}" : (string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('login', function (Request $request) {
            $identifier = trim((string) $request->input('identifier', $request->input('phone', '')));
            $key = $identifier !== '' ? "{$identifier}|{$request->ip()}" : (string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('payment', function (Request $request) {
            $accountKey = $request->user()?->id ?? $request->ip();

            return Limit::perMinute(10)->by((string) $accountKey);
        });
    }
}
