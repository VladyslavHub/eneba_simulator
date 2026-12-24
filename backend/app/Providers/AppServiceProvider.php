<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Bridge\Mailjet\Transport\MailjetTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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
        $this->setUpMail();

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
        // Both send email, and the free quota is 200 a day.
        RateLimiter::for('resend-verification', fn (Request $request) => [
            Limit::perMinute(1)->by('minute:'.$request->user()->id),
            Limit::perHour(5)->by('hour:'.$request->user()->id),
        ]);
        // Keyed on what was typed, so it behaves the same whether or not the account exists.
        RateLimiter::for('forgot-password', fn (Request $request) => [
            Limit::perHour(3)->by('email:'.$this->email($request)),
            Limit::perDay(5)->by('day:'.$this->email($request)),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('reset-password', fn (Request $request) => [
            Limit::perMinute(5)->by('email:'.$this->email($request)),
            Limit::perMinute(60)->by('ip:'.$request->ip()),
        ]);
        // Creating and paying orders, counted separately.
        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(10)
            ->by($request->route()->uri().'|'.$request->user()->id));
    }

    private function setUpMail(): void
    {
        // Mailjet over HTTPS, because Render's free plan blocks SMTP. The timeout stops a slow
        // provider from holding up sign-up.
        Mail::extend('mailjet', fn (array $config) => (new MailjetTransportFactory(null, HttpClient::create(['timeout' => 5, 'max_duration' => 10])))
            ->create(new Dsn('mailjet+api', 'default', $config['key'], $config['secret'])));

        // Keeps Mailjet from routing our one-time links through its click tracker.
        Event::listen(function (MessageSending $event) {
            $event->message->getHeaders()->addTextHeader('X-Mailjet-TrackClick', 'disabled');
        });

        // Links point at the frontend and come from config, never from the request's Host header.
        VerifyEmail::createUrlUsing(fn (User $user) => config('app.frontend_url').URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
            absolute: false,
        ));
        // After "#", which browsers do not send to servers, so the token stays out of access logs.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => config('app.frontend_url')
            .'/reset-password#'.http_build_query(['token' => $token, 'email' => $user->email]));
    }

    private function email(Request $request): string
    {
        $email = $request->input('email');

        return is_string($email) ? Str::lower($email) : '';
    }
}
