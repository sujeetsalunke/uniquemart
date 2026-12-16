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
     * Bootstrap any application services and configure rate limiters.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // 1. Authentication Login Throttle (Max 5 attempts per minute per IP/Email)
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->input('email').'|'.$request->ip())
                ->response(function () {
                    return response()->json([
                        'message' => 'Too many failed login attempts. Your account is temporarily locked for 15 minutes.',
                    ], 429);
                });
        });

        // 2. Authenticated API Throttle (Max 120 requests per minute per user)
        RateLimiter::for('api', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(120)->by($request->user()->id)
                : Limit::perMinute(30)->by($request->ip());
        });

        // 3. Lead Capture Webhook Throttle (Max 60 requests per minute per IP)
        RateLimiter::for('lead-webhook', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // 4. Presigned File Download Throttle (Max 30 downloads per minute per user)
        RateLimiter::for('downloads', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(30)->by($request->user()->id)
                : Limit::perMinute(10)->by($request->ip());
        });

        // 5. Public Website Headless API Rate Limiters
        RateLimiter::for('website-read', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('website-lead', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('website-track', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
