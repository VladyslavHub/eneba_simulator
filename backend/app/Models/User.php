<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // balance_cents is not fillable: only top-up and payment change it. The default here makes
    // a just-created user report 0, as the database does.
    protected $attributes = ['balance_cents' => 0];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * False when the email did not go out. A mail failure is logged, never thrown, so it cannot break sign-up.
     * The daily budget keeps part of the free quota (200 a day) for password resets.
     */
    public function sendVerificationEmail(): bool
    {
        $sent = rescue(fn () => RateLimiter::attempt('verification-mail', 150, fn () => $this->sendEmailVerificationNotification(), 86400), false);
        if (! $sent) {
            Log::warning('Verification email not sent: mail failure or daily budget used up.');
        }

        return (bool) $sent;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
