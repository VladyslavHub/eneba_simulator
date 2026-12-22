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
        // Behind Vercel and Render many visitors can share a proxy's IP address,
        // so the IP limits are only a generous ceiling.
        RateLimiter::for('login', fn (Request $request) => [
            // Strict for one visitor guessing one account. Refused attempts do not count towards
            // the looser per-email limit, so a single stranger cannot lock the owner out.
            Limit::perMinute(5)->by('email-ip:'.$this->email($request).'|'.$request->ip()),
            Limit::perMinute(20)->by('email:'.$this->email($request)),
            Limit::perMinute(60)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(3)->by('email:'.$this->email($request)),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ]);
        // Creating and paying orders, counted separately.
        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(10)
            ->by($request->route()->uri().'|'.$request->user()->id));
    }

    private function email(Request $request): string
    {
        $email = $request->input('email');

        return is_string($email) ? Str::lower($email) : '';
    }
}
