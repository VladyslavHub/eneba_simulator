<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = ['name' => 'Ann', 'email' => 'Ann@Example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'];

    protected function setUp(): void
    {
        parent::setUp();

        // Sessions are only given to requests that come from the frontend.
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_register_sign_out_and_sign_in(): void
    {
        $this->postJson('/api/register', self::ACCOUNT)
            ->assertCreated()
            ->assertExactJson(['data' => ['id' => User::first()->id, 'name' => 'Ann', 'email' => 'ann@example.com', 'balance_cents' => 0, 'email_verified' => false]]);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.email', 'ann@example.com');

        $this->postJson('/api/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();

        $before = session()->getId();
        $this->postJson('/api/login', ['email' => 'ANN@example.com', 'password' => 'secret-pass'])
            ->assertOk()->assertJsonPath('data.name', 'Ann');
        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticated('web');
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->postJson('/api/register', self::ACCOUNT)->assertCreated();
        $this->postJson('/api/register', self::ACCOUNT)->assertJsonValidationErrorFor('email');
        $this->postJson('/api/register', ['email' => 'b@example.com', 'password_confirmation' => 'other-pass'] + self::ACCOUNT)
            ->assertJsonValidationErrorFor('password');
        $this->postJson('/api/login', ['email' => 'ann@example.com', 'password' => 'wrong-pass'])->assertJsonValidationErrorFor('email');
        $this->postJson('/api/login', ['email' => ['a'], 'password' => "a\0b"])->assertUnprocessable();
    }

    public function test_sign_in_attempts_are_limited_without_locking_out_the_owner(): void
    {
        $attempt = fn (string $ip, string $email = 'ann@example.com') => $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/login', ['email' => $email, 'password' => 'wrong-pass']);

        foreach (range(1, 5) as $i) {
            $attempt('10.0.0.1')->assertUnprocessable();
        }
        $attempt('10.0.0.1', 'ANN@example.com')->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', fn (string $message) => preg_match('/^Too many attempts\. Try again in (1 minute|\d+ seconds?)\.$/', $message) === 1);
        // Another visitor, who may be the owner, can still try.
        $attempt('10.0.0.2')->assertUnprocessable();

        // Many addresses together are stopped by the per-email limit: 6 attempts so far, 20 allowed.
        foreach (range(3, 16) as $i) {
            $attempt("10.0.0.{$i}")->assertUnprocessable();
        }
        $attempt('10.0.0.17')->assertTooManyRequests();
        $attempt('10.0.0.17', 'bob@example.com')->assertUnprocessable();
    }

    public function test_a_sign_up_that_loses_the_race_for_an_email_gets_422(): void
    {
        // Another request saves the same email between the check and the insert.
        User::creating(fn () => DB::table('users')->insert(['name' => 'Bea', 'email' => 'ann@example.com', 'password' => 'x']));

        $this->postJson('/api/register', self::ACCOUNT)->assertUnprocessable()->assertJsonValidationErrorFor('email');
    }

    public function test_guests_get_401_json(): void
    {
        foreach ([['get', '/api/user'], ['get', '/api/orders'], ['get', '/api/orders/1'], ['post', '/api/orders'], ['post', '/api/orders/1/pay'], ['post', '/api/logout']] as [$method, $url]) {
            // Without the Accept header, as a browser address bar would ask.
            $this->{$method}($url)->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
        }
    }

    public function test_requests_from_elsewhere_get_no_session(): void
    {
        $this->withHeader('Origin', 'https://evil.example')->postJson('/api/register', self::ACCOUNT)->assertStatus(400);
        $this->assertSame(0, User::count());
    }

    public function test_writes_need_the_csrf_token(): void
    {
        // Laravel skips the CSRF check while testing, so pretend to be in production.
        $this->app['env'] = 'production';

        $this->postJson('/api/register', self::ACCOUNT)->assertStatus(419);

        $this->get('/api/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->postJson('/api/register', self::ACCOUNT, ['X-CSRF-TOKEN' => session()->token()])->assertCreated();
        $this->postJson('/api/orders', [])->assertStatus(419);
    }

    public function test_sign_up_refuses_a_domain_that_cannot_receive_mail(): void
    {
        config(['auth.check_email_domain' => true]);

        // ".invalid" is reserved, so this needs no network.
        $this->withHeader('Origin', 'http://localhost:5173')->postJson('/api/register', [
            'name' => 'Ann', 'email' => 'ann@nowhere.invalid', 'password' => 'password-1', 'password_confirmation' => 'password-1',
        ])->assertJsonValidationErrors(['email' => 'This address cannot receive mail.']);
        $this->assertDatabaseCount('users', 0);
    }
}
