<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApiCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    // =========================================================================
    // Swagger / OpenAPI: POST /api/auth/register
    // =========================================================================
    #[OA\Post(
        path: '/api/auth/register',
        summary: 'Register a new user account',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 100, example: 'Jane Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 150, example: 'jane@catalog.test'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: 'Password123!'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', minLength: 8, example: 'Password123!'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'User registered successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'REGISTER_SUCCESS'),
                        new OA\Property(property: 'message', type: 'string', example: 'User registered successfully.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'access_token', type: 'string'),
                                new OA\Property(property: 'token_type', type: 'string', example: 'bearer'),
                                new OA\Property(property: 'expires_in', type: 'integer', example: 3600),
                                new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->successResponse(
            data: [
                'access_token' => $result['access_token'],
                'token_type' => $result['token_type'],
                'expires_in' => $result['expires_in'],
                'user' => new UserResource($result['user']),
            ],
            message: ApiCode::REGISTER_SUCCESS->message(),
            code: ApiCode::REGISTER_SUCCESS
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: POST /api/auth/login
    // =========================================================================
    #[OA\Post(
        path: '/api/auth/login',
        summary: 'Authenticate user and issue JWT',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@catalog.test'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Password123!'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'LOGIN_SUCCESS'),
                        new OA\Property(property: 'message', type: 'string', example: 'Login successful.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'access_token', type: 'string'),
                                new OA\Property(property: 'token_type', type: 'string', example: 'bearer'),
                                new OA\Property(property: 'expires_in', type: 'integer', example: 3600),
                                new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Invalid credentials', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if ($result === null) {
            return $this->errorResponse(ApiCode::INVALID_CREDENTIALS);
        }

        return $this->successResponse(
            data: [
                'access_token' => $result['access_token'],
                'token_type' => $result['token_type'],
                'expires_in' => $result['expires_in'],
                'user' => new UserResource($result['user']),
            ],
            message: ApiCode::LOGIN_SUCCESS->message(),
            code: ApiCode::LOGIN_SUCCESS
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: GET /api/auth/me
    // =========================================================================
    #[OA\Get(
        path: '/api/auth/me',
        summary: 'Get authenticated user profile',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Authenticated user retrieved',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'User profile retrieved successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/User'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated or revoked token', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');

        return $this->successResponse(
            data: new UserResource($user),
            message: 'User profile retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: POST /api/auth/logout
    // =========================================================================
    #[OA\Post(
        path: '/api/auth/logout',
        summary: 'Revoke current JWT token',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Logout successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'LOGOUT_SUCCESS'),
                        new OA\Property(property: 'message', type: 'string', example: 'Logout successful.'),
                        new OA\Property(property: 'data', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated or revoked token', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');
        $this->authService->logout($user);

        return $this->successResponse(
            data: null,
            message: ApiCode::LOGOUT_SUCCESS->message(),
            code: ApiCode::LOGOUT_SUCCESS
        );
    }
}
