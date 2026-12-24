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

    // bcrypt ignores everything after 72 bytes.
    private const NEW_PASSWORD = ['bail', 'required', 'string', 'min:8', 'max:72', self::TEXT, 'confirmed'];

    public function register(Request $request): JsonResponse
    {
        $this->requireSession($request);
        $this->lowercaseEmail($request);

        $data = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:100', self::TEXT],
            'email' => ['bail', 'required', 'string', 'max:255', self::TEXT, 'email', 'unique:users'],
            'password' => self::NEW_PASSWORD,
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

    public function resendVerification(Request $request): Response
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            abort_unless($user->sendVerificationEmail(), 503, 'We could not send the email. Please try again later.');
        }

        return response()->noContent();
    }

    /**
     * The link in the verification email. The signature proves we made it, so no sign-in is needed
     * and it works on any device. It always ends on a page of the frontend.
     */
    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        // Relative: the signature covers the path only, as the host differs behind the proxies.
        $user = $request->hasValidRelativeSignature() ? User::find($id) : null;
        $valid = $user && hash_equals(sha1($user->getEmailForVerification()), $hash);

        if ($valid && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->away(config('app.frontend_url').'/verify-email?status='.($valid ? 'ok' : 'invalid'));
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
        return response()->json(['data' => $user->only('id', 'name', 'email') + ['email_verified' => $user->hasVerifiedEmail()]], $status);
    }
}
