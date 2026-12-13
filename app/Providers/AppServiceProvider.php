<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Vite::prefetch(concurrency: 3);

        RateLimiter::for('admissions', function (Request $request): array {
            $email = is_string($request->input('email'))
                ? Str::lower(trim($request->input('email')))
                : '';

            return [
                Limit::perMinutes(10, 5)->by('ip:'.$request->ip()),
                Limit::perMinutes(10, 5)->by('email:'.$email.'|'.$request->ip()),
            ];
        });
    }
}
