<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Rejects null bytes and broken UTF-8, which would end in a server error.
    private const TEXT = 'regex:/^[^\x00]*$/u';

    private const NAME = ['bail', 'required', 'string', 'max:100', self::TEXT];

    // bcrypt ignores everything after 72 bytes.
    private const NEW_PASSWORD = ['bail', 'required', 'string', 'min:8', 'max:72', self::TEXT, 'confirmed'];

    // Demo money, so the limits only keep the numbers sensible.
    private const MAX_TOP_UP_EUROS = 500;

    private const MAX_BALANCE_CENTS = 1_000_000;

    public function register(Request $request): JsonResponse
    {
        $this->requireSession($request);
        $this->lowercaseEmail($request);

        // "dns" also refuses domains that cannot receive mail: bounces harm the sender's reputation.
        $email = config('auth.check_email_domain') ? 'email:rfc,dns' : 'email';

        $data = $request->validate([
            'name' => self::NAME,
            'email' => ['bail', 'required', 'string', 'max:255', self::TEXT, $email, 'unique:users'],
            'password' => self::NEW_PASSWORD,
        ], [
            // One message for both checks: a well-formed address can still have a domain without mail.
            'email.email' => 'This address cannot receive mail. Check it for typos.',
        ]);

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            // Another sign-up took the email after the check above.
            throw ValidationException::withMessages(['email' => 'The email has already been taken.']);
        }
        Auth::guard('web')->login($user);
        // A new session id, so an id planted before sign-in is worthless.
        $request->session()->regenerate();
        $user->sendVerificationEmail();

        return $this->userResponse($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $this->requireSession($request);
        $this->lowercaseEmail($request);

        $credentials = $request->validate([
            'email' => ['bail', 'required', 'string', 'max:255', self::TEXT],
            'password' => ['bail', 'required', 'string', 'max:72', self::TEXT],
        ]);

        if (! Auth::guard('web')->attempt($credentials)) {
            // The same message for both, so it does not reveal which emails have accounts.
            throw ValidationException::withMessages(['email' => 'Wrong email or password.']);
        }

        $request->session()->regenerate();

        return $this->userResponse(Auth::guard('web')->user());
    }

    public function logout(Request $request): Response
    {
        $this->requireSession($request);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function user(Request $request): JsonResponse
    {
        return $this->userResponse($request->user());
    }

    public function updateName(Request $request): JsonResponse
    {
        // Only the name: the email is what was verified, so it cannot be changed here.
        $request->user()->update($request->validate(['name' => self::NAME]));

        return $this->userResponse($request->user());
    }

    /** Adds demo money to the balance. No real money is involved. */
    public function topUp(Request $request): JsonResponse
    {
        $amount = $request->validate([
            'amount' => ['bail', 'required', 'numeric', 'decimal:0,2', 'between:0.01,'.self::MAX_TOP_UP_EUROS],
        ])['amount'];
        $cents = (int) round($amount * 100);

        // One UPDATE that both checks the limit and adds, so parallel top-ups cannot pass it together.
        $added = User::whereKey($request->user()->id)
            ->where('balance_cents', '<=', self::MAX_BALANCE_CENTS - $cents)
            ->increment('balance_cents', $cents);
        abort_if($added === 0, 409, 'Your balance can be at most €10,000.');

        return $this->userResponse($request->user()->refresh());
    }

    public function changePassword(Request $request): Response
    {
        $this->requireSession($request);
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'max:72', self::TEXT, 'current_password:web'],
            'password' => self::NEW_PASSWORD,
        ]);

        // Other sessions still hold the old password's hash, so Sanctum signs them out.
        // This one gets the new hash when the request ends, and stays signed in.
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();
        // A reset link asked for earlier must not undo the change.
        Password::deleteToken($request->user());

        return response()->noContent();
    }

    public function resendVerification(Request $request): Response
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            abort_unless($user->sendVerificationEmail(), 503, 'We could not send the email. Please try again later.');
        }

        return response()->noContent();
    }

    /**
     * Where links sent before the confirm button point. Opening a link must not verify, because mail
     * scanners open links too, so this only passes it on to the page with the button.
     */
    public function openVerificationLink(Request $request, string $id, string $hash): RedirectResponse
    {
        $link = ['id' => $id, 'hash' => $hash] + $request->only('expires', 'signature');

        return redirect()->away(config('app.frontend_url').'/verify-email#'.http_build_query($link));
    }

    /**
     * The confirm button. The signature proves we made the link, so no sign-in is needed
     * and it works on any device.
     */
    public function verifyEmail(Request $request): Response
    {
        $this->requireSession($request);
        $data = $request->validate([
            'id' => ['bail', 'required', 'string', 'regex:/^[0-9]{1,18}$/'],
            // A SHA-1. Braces, for example, would make route() below throw.
            'hash' => ['bail', 'required', 'string', 'regex:/^[0-9a-f]{40}$/'],
            'expires' => ['bail', 'required', 'string', 'regex:/^[0-9]{1,18}$/'],
            'signature' => ['bail', 'required', 'string', 'max:64', self::TEXT],
        ]);

        // The parts arrive in the body, so access logs do not record them. Put the signed address
        // back together to check it. It is relative, as the host differs behind the proxies.
        $path = route('verification.verify', ['id' => $data['id'], 'hash' => $data['hash']], absolute: false);
        $link = Request::create($path.'?'.http_build_query(['expires' => $data['expires'], 'signature' => $data['signature']]));
        $user = $link->hasValidRelativeSignature() ? User::find($data['id']) : null;

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $data['hash'])) {
            throw ValidationException::withMessages(['signature' => 'This verification link is invalid or has expired.']);
        }
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return response()->noContent();
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $this->lowercaseEmail($request);
        $data = $request->validate(['email' => ['bail', 'required', 'string', 'max:255', self::TEXT, 'email']]);

        // Sent after the response, so an existing account does not answer more slowly than an unknown one.
        defer(fn () => Password::sendResetLink($data));

        return response()->json(['message' => 'If an account exists for that email, we have sent a reset link.']);
    }

    public function resetPassword(Request $request): Response
    {
        $this->lowercaseEmail($request);
        $data = $request->validate([
            'token' => ['bail', 'required', 'string', 'max:255', self::TEXT],
            'email' => ['bail', 'required', 'string', 'max:255', self::TEXT],
            'password' => self::NEW_PASSWORD,
        ]);

        // Other sessions end by themselves: Sanctum signs out a session whose password has changed.
        // The lock makes parallel requests take turns, so one link cannot be used twice.
        // Following the link also proves the address is theirs, so it counts as verified.
        $status = Cache::lock('password-reset:'.$data['email'], 10)->block(5, fn () => Password::reset(
            $data,
            fn (User $user, string $password) => $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save(),
        ));

        if ($status !== Password::PASSWORD_RESET) {
            // One message for a wrong token and an unknown email.
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired.']);
        }

        return response()->noContent();
    }

    /** Only requests from our own frontend (SANCTUM_STATEFUL_DOMAINS) get a session and a CSRF check. */
    private function requireSession(Request $request): void
    {
        abort_unless($request->hasSession(), 400, 'Sign-in works only from the website.');
    }

    /** PostgreSQL compares text case-sensitively, so emails are stored and looked up in lower case. */
    private function lowercaseEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }

    private function userResponse(User $user, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $user->only('id', 'name', 'email', 'balance_cents') + ['email_verified' => $user->hasVerifiedEmail()]], $status);
    }
}
