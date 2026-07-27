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
        // Define rate limiter for API v1: limit to 60 requests/minute.
        // Keying by authenticated user ID (with fallback to IP address) prevents users
        // behind a shared public NAT (e.g. corporate network) from sharing and exhausting
        // each other's rate limit buckets.
        RateLimiter::for('api-v1', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        \App\Models\StockMovement::observe(\App\Observers\StockMovementObserver::class);
    }
}
