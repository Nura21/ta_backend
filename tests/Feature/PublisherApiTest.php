<?php

namespace Tests\Feature;

use App\Enums\ApiCode;
use App\Enums\TableName;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublisherApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create([
            'email' => 'publisher-tester@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $this->token = (string) $this->postJson('/api/auth/login', [
            'email' => 'publisher-tester@catalog.test',
            'password' => 'Password123!',
        ])->json('data.access_token');
    }

    public function test_can_crud_publisher_successfully(): void
    {
        // Create
        $createResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/publishers', [
                'name' => 'Mizan Pustaka',
                'address' => 'Bandung, Indonesia',
                'website' => 'https://mizan.com',
            ]);

        $createResponse->assertCreated()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::CREATED->value,
                'data' => [
                    'name' => 'Mizan Pustaka',
                    'website' => 'https://mizan.com',
                ],
            ]);

        $publisherId = (int) $createResponse->json('data.id');

        // Show
        $showResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson("/api/publishers/{$publisherId}");

        $showResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'id' => $publisherId,
                    'books_count' => 0,
                ],
            ]);

        // Update
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson("/api/publishers/{$publisherId}", [
                'name' => 'Mizan Pustaka Updated',
                'address' => 'Jakarta, Indonesia',
                'website' => 'https://mizanstore.com',
            ]);

        $updateResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'name' => 'Mizan Pustaka Updated',
                ],
            ]);

        // Delete (no books attached)
        $deleteResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/publishers/{$publisherId}");

        $deleteResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
            ]);

        $this->assertDatabaseMissing(TableName::PUBLISHERS->value, ['id' => $publisherId]);
    }

    public function test_can_list_search_sort_and_paginate_publishers(): void
    {
        Publisher::factory()->create(['name' => 'Zeta Press']);
        Publisher::factory()->create(['name' => 'Alpha Press']);
        Publisher::factory()->create(['name' => 'Omega Media']);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/publishers?search=Press&sort_by=name&sort_order=asc&per_page=1&page=1');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'meta' => [
                    'current_page' => 1,
                    'per_page' => 1,
                    'total' => 2,
                    'last_page' => 2,
                ],
            ])
            ->assertJsonPath('data.0.name', 'Alpha Press');
    }

    public function test_create_publisher_validation_fails_with_422(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/publishers', [
                'name' => '',
                'website' => 'not-a-valid-url',
            ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::VALIDATION_ERROR->value,
            ])
            ->assertJsonValidationErrors(['name', 'website']);
    }

    public function test_delete_publisher_with_existing_books_returns_409_conflict(): void
    {
        $author = Author::factory()->create();
        $publisher = Publisher::factory()->create();
        Book::factory()->create([
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/publishers/{$publisher->id}");

        $response->assertConflict()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::RESOURCE_IN_USE->value,
            ]);

        $this->assertDatabaseHas(TableName::PUBLISHERS->value, ['id' => $publisher->id]);
    }
}
