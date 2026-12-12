<?php

namespace App\Services;

use App\Models\RevokedToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthService
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, access_token: string, token_type: string, expires_in: int}
     */
    public function register(array $data): array
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => Hash::make($data['password']),
        ]);

        /** @var JWTGuard $guard */
        $guard = auth('api');
        $token = (string) $guard->login($user);

        return $this->buildTokenPayload($user, $token);
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: User, access_token: string, token_type: string, expires_in: int}|null
     */
    public function login(array $credentials): ?array
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');

        $token = $guard->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ]);

        if (! is_string($token) || $token === '') {
            return null;
        }

        /** @var User $user */
        $user = $guard->user();

        return $this->buildTokenPayload($user, $token);
    }

    public function logout(User $user): void
    {
        $payload = JWTAuth::parseToken()->getPayload();
        $jti = (string) $payload->get('jti');
        $exp = (int) $payload->get('exp');

        RevokedToken::query()->firstOrCreate(
            ['token_jti' => $jti],
            [
                'user_id' => $user->id,
                'expires_at' => Carbon::createFromTimestamp($exp),
            ]
        );
    }

    /**
     * @return array{user: User, access_token: string, token_type: string, expires_in: int}
     */
    private function buildTokenPayload(User $user, string $token): array
    {
        return [
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => ((int) config('jwt.ttl', 60)) * 60,
        ];
    }
}
