<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
            'role' => ['prohibited'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'password' => $data['password'],
            'role' => User::ROLE_STUDENT,
        ]);

        Log::info('auth.registered', ['user_id' => $user->id, 'role' => $user->role]);

        return $this->issueToken($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $user = User::where('email', Str::lower(trim($data['email'])))->first();
        if (!$user || !Hash::check($data['password'], $user->getAuthPassword())) {
            throw new ApiException('INVALID_CREDENTIALS', 'The supplied credentials are invalid.', 401);
        }

        Log::info('auth.signed_in', ['user_id' => $user->id, 'role' => $user->role]);

        return $this->issueToken($user, 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        Log::info('auth.signed_out', ['user_id' => $user->id]);

        return response()->json(['message' => 'Signed out.']);
    }

    public function me(Request $request): array
    {
        return ['user' => $this->userPayload($request->user())];
    }

    private function issueToken(User $user, int $status): JsonResponse
    {
        $minutes = max(1, (int) config('security.token_expiration_minutes', 60));
        $token = $user->createToken(
            'consultation-scheduler',
            ['*'],
            now()->addMinutes($minutes)
        );

        return response()->json([
            'access_token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => $this->userPayload($user),
        ], $status);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role,
        ];
    }
}
