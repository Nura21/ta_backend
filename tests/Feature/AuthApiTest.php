<?php

namespace Tests\Feature;

use App\Enums\ApiCode;
use App\Enums\TableName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_jwt(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test User',
            'email' => 'testuser@catalog.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::REGISTER_SUCCESS->value,
            ])
            ->assertJsonStructure([
                'success',
                'code',
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => ['id', 'name', 'email'],
                ],
            ]);

        $this->assertDatabaseHas(TableName::USERS->value, [
            'email' => 'testuser@catalog.test',
            'name' => 'Test User',
        ]);
    }

    public function test_register_fails_with_validation_errors(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::VALIDATION_ERROR->value,
            ])
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@catalog.test',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::LOGIN_SUCCESS->value,
                'data' => [
                    'token_type' => 'bearer',
                    'user' => [
                        'email' => 'admin@catalog.test',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'data' => ['access_token', 'token_type', 'expires_in', 'user'],
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@catalog.test',
            'password' => 'WrongPassword!',
        ]);

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::INVALID_CREDENTIALS->value,
            ]);
    }

    public function test_authenticated_user_can_get_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'profile@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'profile@catalog.test',
            'password' => 'Password123!',
        ]);

        $token = $loginResponse->json('data.access_token');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'id' => $user->id,
                    'email' => 'profile@catalog.test',
                ],
            ]);
    }

    public function test_protected_endpoint_rejects_unauthenticated_request(): void
    {
        $response = $this->getJson('/api/auth/me');

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::UNAUTHENTICATED->value,
            ]);
    }

    public function test_protected_endpoint_rejects_unauthenticated_request_without_json_accept_header(): void
    {
        $response = $this->get('/api/auth/me');

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::UNAUTHENTICATED->value,
            ]);
    }

    public function test_logout_revokes_token_and_subsequent_requests_are_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'logout@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'logout@catalog.test',
            'password' => 'Password123!',
        ]);

        $token = $loginResponse->json('data.access_token');

        $logoutResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout');

        $logoutResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::LOGOUT_SUCCESS->value,
            ]);

        $this->assertDatabaseHas(TableName::REVOKED_TOKENS->value, [
            'user_id' => $user->id,
        ]);

        $meAfterLogout = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me');

        $meAfterLogout->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::TOKEN_REVOKED->value,
            ]);
    }

    public function test_api_responses_include_standard_json_security_and_cors_headers(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
        ])->get('/api/auth/me');

        $response->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-XSS-Protection', '0')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);

        $preflight = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type, Accept',
        ])->options('/api/books');

        $preflight->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Credentials', 'true')
            ->assertHeader('Access-Control-Max-Age', '3600');
    }

    public function test_email_is_normalized_to_lowercase_on_register_and_login(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Case Tester',
            'email' => 'CaseUser@Catalog.TEST',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('data.user.email', 'caseuser@catalog.test');

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'CASEUSER@CATALOG.TEST',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('data.user.email', 'caseuser@catalog.test');
    }

    public function test_root_endpoint_and_swagger_documentation_return_200(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'ok',
            ])
            ->assertJsonStructure(['success', 'name', 'status', 'documentation', 'health']);

        $this->get('/api/documentation')
            ->assertOk();
    }
}
