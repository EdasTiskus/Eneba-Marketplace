<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Token authentication with Laravel Sanctum (see docs/ARCHITECTURE.md).
 * Login/register return a bearer token; the frontend sends it as
 * "Authorization: Bearer <token>". Only a SHA-256 hash of it is stored.
 */
class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        // The 'hashed' cast on User bcrypt-hashes the password automatically.
        $user = User::create($request->validated());

        return $this->tokenResponse($user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        // Always run bcrypt, even for unknown emails (against a dummy hash).
        // Otherwise "no such user" answers faster than "wrong password", and
        // response times would reveal which emails have accounts (timing attack).
        $hash = $user?->password ?? self::dummyHash();
        $passwordOk = Hash::check($request->validated('password'), $hash);

        // Same error for both cases, so the message doesn't reveal it either.
        if (! $user || ! $passwordOk) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        return $this->tokenResponse($user, 200);
    }

    /** Revokes the token used for this request (server-side logout). */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();   // 204
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * The shared demo account, shown on the login page for reviewers. Read
     * from the same config DemoUserSeeder uses, so it always matches the
     * account the server actually created. Its password is public on
     * purpose (also in the README). 404 when no demo account is configured.
     */
    public function demoAccount(): JsonResponse
    {
        $password = config('demo.user_password');
        abort_if(! $password, 404);

        return response()->json(['data' => ['email' => config('demo.user_email'), 'password' => $password]]);
    }

    /** A valid bcrypt hash of a random value, computed once per process. */
    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(bin2hex(random_bytes(16)));
    }

    private function tokenResponse(User $user, int $status): JsonResponse
    {
        // Returns "<id>|<random>" ONCE; the database only keeps a hash.
        // Expiry comes from config/sanctum.php ('expiration' = 7 days).
        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'token' => $token,
            ],
        ], $status);
    }
}
