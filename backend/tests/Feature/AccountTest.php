<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const CHANGE = ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Origin', 'http://localhost:5173');
        $this->user = User::factory()->create(['name' => 'Ann', 'email' => 'ann@example.com', 'password' => 'old-password']);
    }

    private function signIn(): void
    {
        $this->postJson('/api/login', ['email' => 'ann@example.com', 'password' => 'old-password'])->assertOk();
        $this->app['auth']->forgetGuards();
    }

    public function test_only_the_name_can_be_changed(): void
    {
        $this->signIn();

        $this->postJson('/api/user', ['name' => 'Bea', 'email' => 'bea@example.com'])
            ->assertOk()->assertJsonPath('data.name', 'Bea')->assertJsonPath('data.email', 'ann@example.com');
        $this->assertSame('ann@example.com', $this->user->fresh()->email);
        $this->postJson('/api/user', ['name' => ''])->assertJsonValidationErrorFor('name');
        $this->postJson('/api/user', ['name' => str_repeat('a', 101)])->assertJsonValidationErrorFor('name');
    }

    public function test_changing_the_password_keeps_this_session_and_ends_the_others(): void
    {
        $this->signIn();
        // Another session that signed in and has made no request since.
        $other = session()->all();
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->signIn();
        $resetToken = Password::createToken($this->user);

        $this->postJson('/api/user/password', self::CHANGE)->assertNoContent();

        $this->assertTrue(Hash::check('new-password', $this->user->fresh()->password));
        $this->assertFalse(Password::tokenExists($this->user->fresh(), $resetToken));
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertOk();

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withSession($other)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_bad_password_changes_are_refused_and_limited(): void
    {
        $this->signIn();

        $this->postJson('/api/user/password', ['current_password' => 'wrong-pass'] + self::CHANGE)->assertJsonValidationErrorFor('current_password');
        $this->postJson('/api/user/password', ['password' => 'short', 'password_confirmation' => 'short'] + self::CHANGE)->assertJsonValidationErrorFor('password');
        $this->postJson('/api/user/password', ['password_confirmation' => 'other-pass'] + self::CHANGE)->assertJsonValidationErrorFor('password');
        $this->postJson('/api/user/password', ['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)] + self::CHANGE)->assertJsonValidationErrorFor('password');
        $this->postJson('/api/user/password', [])->assertJsonValidationErrorFor('current_password');
        $this->postJson('/api/user/password', self::CHANGE)->assertTooManyRequests();

        $this->assertTrue(Hash::check('old-password', $this->user->fresh()->password));
    }

    public function test_guests_cannot_change_an_account_and_writes_need_the_csrf_token(): void
    {
        $this->postJson('/api/user', ['name' => 'Bea'])->assertUnauthorized();
        $this->postJson('/api/user/password', self::CHANGE)->assertUnauthorized();

        $this->signIn();
        // Laravel skips the CSRF check while testing, so pretend to be in production.
        $this->app['env'] = 'production';
        $this->postJson('/api/user', ['name' => 'Bea'])->assertStatus(419);
        $this->postJson('/api/user/password', self::CHANGE)->assertStatus(419);
    }
}
