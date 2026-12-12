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

class AuthorApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create([
            'email' => 'author-tester@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $this->token = (string) $this->postJson('/api/auth/login', [
            'email' => 'author-tester@catalog.test',
            'password' => 'Password123!',
        ])->json('data.access_token');
    }

    public function test_can_crud_author_successfully(): void
    {
        // Create
        $createResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/authors', [
                'name' => 'Tere Liye',
                'bio' => 'Indonesian fiction writer.',
                'birth_date' => '1979-05-21',
            ]);

        $createResponse->assertCreated()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::CREATED->value,
                'data' => [
                    'name' => 'Tere Liye',
                    'birth_date' => '1979-05-21',
                ],
            ]);

        $authorId = (int) $createResponse->json('data.id');

        // Show
        $showResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson("/api/authors/{$authorId}");

        $showResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'id' => $authorId,
                    'name' => 'Tere Liye',
                    'books_count' => 0,
                ],
            ]);

        // Update
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson("/api/authors/{$authorId}", [
                'name' => 'Tere Liye (Updated)',
                'bio' => 'Updated bio.',
                'birth_date' => '1979-05-21',
            ]);

        $updateResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'name' => 'Tere Liye (Updated)',
                ],
            ]);

        // Delete (no books attached)
        $deleteResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/authors/{$authorId}");

        $deleteResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
            ]);

        $this->assertDatabaseMissing(TableName::AUTHORS->value, ['id' => $authorId]);
    }

    public function test_can_list_search_sort_and_paginate_authors(): void
    {
        Author::factory()->create(['name' => 'Charlie Author', 'birth_date' => '1980-01-01']);
        Author::factory()->create(['name' => 'Alice Author', 'birth_date' => '1990-01-01']);
        Author::factory()->create(['name' => 'Bob Writer', 'birth_date' => '1970-01-01']);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/authors?search=Author&sort_by=name&sort_order=asc&per_page=1&page=1');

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
            ->assertJsonPath('data.0.name', 'Alice Author');
    }

    public function test_create_author_validation_fails_with_422(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/authors', [
                'name' => '',
                'birth_date' => '2099-01-01',
            ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::VALIDATION_ERROR->value,
            ])
            ->assertJsonValidationErrors(['name', 'birth_date']);
    }

    public function test_delete_author_with_existing_books_returns_409_conflict(): void
    {
        $author = Author::factory()->create();
        $publisher = Publisher::factory()->create();
        Book::factory()->create([
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/authors/{$author->id}");

        $response->assertConflict()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::RESOURCE_IN_USE->value,
            ]);

        $this->assertDatabaseHas(TableName::AUTHORS->value, ['id' => $author->id]);
    }

    public function test_show_missing_author_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/authors/999999');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::NOT_FOUND->value,
            ]);
    }
}
