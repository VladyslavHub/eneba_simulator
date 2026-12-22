<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Behind Vercel and Render many visitors share a proxy's IP address, so the strict limit
        // is per email and the IP limit is only a generous ceiling.
        foreach (['login' => [5, 60], 'register' => [3, 20]] as $name => [$perEmail, $perIp]) {
            RateLimiter::for($name, function (Request $request) use ($perEmail, $perIp) {
                $email = $request->input('email');

                return [
                    Limit::perMinute($perEmail)->by('email:'.(is_string($email) ? Str::lower($email) : '')),
                    Limit::perMinute($perIp)->by('ip:'.$request->ip()),
                ];
            });
        }
    }
}
