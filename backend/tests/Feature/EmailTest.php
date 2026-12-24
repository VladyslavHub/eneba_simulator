<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Bridge\Mailjet\Transport\MailjetApiTransport;

class EmailTest extends CheckoutTestCase
{
    use RefreshDatabase;

    private const ACCOUNT = ['name' => 'Ann', 'email' => 'ann@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.frontend_url' => 'https://shop.example']);
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    /** What the confirm button sends: the parts after "#" in the emailed link. */
    private function verificationData(User $user): array
    {
        $url = (new VerifyEmail)->toMail($user)->actionUrl;
        $this->assertStringStartsWith('https://shop.example/verify-email#', $url);
        parse_str(parse_url($url, PHP_URL_FRAGMENT), $data);

        return $data;
    }

    public function test_sign_up_sends_the_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/register', self::ACCOUNT)->assertCreated();

        Notification::assertSentTo(User::sole(), VerifyEmail::class);
    }

    public function test_a_mail_failure_does_not_break_sign_up(): void
    {
        // The mailjet mailer without keys throws when it is used.
        config(['mail.default' => 'mailjet']);

        $this->postJson('/api/register', self::ACCOUNT)->assertCreated();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_the_mailjet_mailer_can_be_built(): void
    {
        config(['mail.mailers.mailjet.key' => 'test-key', 'mail.mailers.mailjet.secret' => 'test-secret']);

        $this->assertInstanceOf(MailjetApiTransport::class, Mail::mailer('mailjet')->getSymfonyTransport());
    }

    public function test_the_button_verifies_without_signing_in_whatever_the_host(): void
    {
        $user = User::factory()->unverified()->create();
        $data = $this->verificationData($user);

        $this->postJson('http://internal-host.example/api/email/verify', $data)->assertNoContent();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        // A second press is fine.
        $this->postJson('/api/email/verify', $data)->assertNoContent();
    }

    public function test_opening_a_link_verifies_nothing(): void
    {
        $user = User::factory()->unverified()->create();
        $data = $this->verificationData($user);
        // The form of the links sent before the button.
        $old = "/api/email/verify/{$data['id']}/{$data['hash']}?expires={$data['expires']}&signature={$data['signature']}";

        $this->get('http://internal-host.example'.$old)
            ->assertRedirect('https://shop.example/verify-email#'.http_build_query($data));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_changed_or_expired_link_is_refused(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $data = $this->verificationData($user);
        $refused = fn (array $change) => $this->postJson('/api/email/verify', $change + $data)->assertUnprocessable();

        $refused(['id' => (string) $other->id]);
        $refused(['hash' => sha1($other->email)]);
        $refused(['hash' => '{x}']);
        $refused(['expires' => (string) ($data['expires'] + 60)]);
        $refused(['signature' => str_repeat('0', 64)]);
        $refused(['signature' => ['a']]);
        $this->travel(61)->minutes();
        $refused([]);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_the_button_needs_the_csrf_token(): void
    {
        $user = User::factory()->unverified()->create();
        $data = $this->verificationData($user);
        // Laravel skips the CSRF check while testing, so pretend to be in production.
        $this->app['env'] = 'production';

        $this->postJson('/api/email/verify', $data)->assertStatus(419);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_only_voting_needs_a_verified_email(): void
    {
        $slug = $this->offer(1)->product->slug;
        $this->actingAs(User::factory()->unverified()->create());

        $this->postJson("/api/products/{$slug}/vote", ['vote' => 'like'])
            ->assertForbidden()->assertJsonPath('message', 'Verify your email address to vote.');
        $this->assertDatabaseCount('product_votes', 0);
        $this->postJson("/api/products/{$slug}/wishlist", ['wishlisted' => true])->assertNoContent();
        $this->getJson('/api/user')->assertJsonPath('data.email_verified', false);
    }

    public function test_resend_is_limited_and_skips_verified_users(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        $this->postJson('/api/email/resend')->assertNoContent();
        $this->postJson('/api/email/resend')->assertTooManyRequests();
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);

        $verified = User::factory()->create();
        $this->actingAs($verified)->postJson('/api/email/resend')->assertNoContent();
        Notification::assertNotSentTo($verified, VerifyEmail::class);
    }

    public function test_forgot_password_answers_the_same_for_known_and_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ann@example.com']);

        $known = $this->postJson('/api/forgot-password', ['email' => 'Ann@Example.com'])->assertOk();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'bob@example.com'])->assertOk();

        $this->assertSame($known->getContent(), $unknown->getContent());
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user) {
            return str_starts_with($mail->toMail($user)->actionUrl, 'https://shop.example/reset-password#token=');
        });
        Notification::assertCount(1);

        // Three an hour for each email, existing or not.
        foreach (['ann@example.com', 'bob@example.com'] as $email) {
            $this->postJson('/api/forgot-password', ['email' => $email])->assertOk();
            $this->postJson('/api/forgot-password', ['email' => $email])->assertOk();
            $this->postJson('/api/forgot-password', ['email' => $email])->assertTooManyRequests();
        }
    }

    public function test_a_reset_changes_the_password_once_and_ends_other_sessions(): void
    {
        $user = User::factory()->create(['email' => 'ann@example.com', 'password' => 'old-password']);
        // A session that was signed in before the reset.
        $this->postJson('/api/login', ['email' => 'ann@example.com', 'password' => 'old-password'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertOk();
        $body = ['email' => 'ann@example.com', 'token' => Password::createToken($user), 'password' => 'new-password', 'password_confirmation' => 'new-password'];

        $this->postJson('/api/reset-password', $body)->assertNoContent();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
        // The token is used up.
        $this->postJson('/api/reset-password', $body)->assertJsonValidationErrorFor('email');
    }

    public function test_bad_reset_attempts_get_one_message_and_are_limited(): void
    {
        User::factory()->create(['email' => 'ann@example.com']);
        $body = ['token' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        $message = 'This reset link is invalid or has expired.';

        $this->postJson('/api/reset-password', ['email' => 'bob@example.com'] + $body)->assertJsonPath('message', $message);
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/reset-password', ['email' => 'ann@example.com'] + $body)->assertJsonPath('message', $message);
        }
        $this->postJson('/api/reset-password', ['email' => 'ann@example.com'] + $body)->assertTooManyRequests();
    }

    public function test_a_reset_verifies_the_email_and_only_five_links_a_day_are_allowed(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $token = Password::createToken($user);
        $this->withHeader('Origin', 'http://localhost:5173')->postJson('/api/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertNoContent();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        foreach (range(1, 5) as $i) {
            $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();
            $this->travel(1)->hours();
        }
        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(429);
    }
}
