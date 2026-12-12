<?php

namespace App\Http\Middleware;

use App\Enums\ApiCode;
use App\Models\RevokedToken;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenNotRevoked
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $payload = JWTAuth::parseToken()->getPayload();
        } catch (JWTException) {
            return $this->errorResponse(ApiCode::UNAUTHENTICATED);
        }

        $jti = (string) $payload->get('jti');

        if ($jti !== '' && RevokedToken::query()->where('token_jti', $jti)->exists()) {
            return $this->errorResponse(ApiCode::TOKEN_REVOKED);
        }

        return $next($request);
    }
}
