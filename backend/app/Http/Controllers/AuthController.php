<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Rejects null bytes and broken UTF-8, which would end in a server error.
    private const TEXT = 'regex:/^[^\x00]*$/u';

    public function register(Request $request): JsonResponse
    {
        $this->requireSession($request);
        $this->lowercaseEmail($request);

        $data = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:100', self::TEXT],
            'email' => ['bail', 'required', 'string', 'max:255', self::TEXT, 'email', 'unique:users'],
            // bcrypt ignores everything after 72 bytes.
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72', self::TEXT, 'confirmed'],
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
        return response()->json(['data' => $user->only('id', 'name', 'email')], $status);
    }
}
