<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
    // 1. Define the 'by-email' limiter. The closure receives the current request
    //    and returns a list of limits; the request is blocked if ANY limit is exceeded.
    // Structure: RateLimiter::for('NAME', function (Request $request) {
    //                return [ LIMIT_ONE, LIMIT_TWO ];
    //            });

    RateLimiter::for('by-email', function (Request $request) {
        return [
            // Limit one: 5 per minute, counted per route and per email.
            // Lowercase the email so "A@x.com" and "a@x.com" share a counter.
            Limit::perMinute(5)->by($request->path() . '|' . Str::lower((string) $request->input('email'))),
            // Limit two: 30 per minute per IP and route, as a broad safety net.
            Limit::perMinute(30)->by($request->path() . '|' . $request->ip()),
        ];
    });

    RateLimiter::for('by-ip', function (Request $request) {
        return Limit::perMinute(20)->by($request->path() . '|' . $request->ip());
    });

        // 2. Limit one: 5 per minute, counted per route and per email.
        //    Lowercase the email so "A@x.com" and "a@x.com" share a counter.
        //    Cast to string first so a missing email doesn't cause an error.
        //    The key combines the route path and the email with a "|" between them.
        // Structure: Limit::perMinute(NUMBER)->by($request->path() . '|' . Str::lower((string) $request->input('FIELD')))

        

        // 3. Limit two: 30 per minute per IP and route, as a broad safety net.
        // Structure: Limit::perMinute(NUMBER)->by($request->path() . '|' . $request->ip())


    // 4. Define the 'by-ip' limiter for register, with one limit:
    //    20 per minute, counted per route and per IP.
    // Structure: RateLimiter::for('NAME', function (Request $request) {
    //                return Limit::perMinute(NUMBER)->by($request->path() . '|' . $request->ip());
    //            });
}
}
