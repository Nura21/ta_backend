<?php

namespace Tests\Feature;

use App\Enums\ApiCode;
use App\Enums\TableName;
use App\Models\Author;
use App\Models\Book;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create([
            'email' => 'book-tester@catalog.test',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $this->token = (string) $this->postJson('/api/auth/login', [
            'email' => 'book-tester@catalog.test',
            'password' => 'Password123!',
        ])->json('data.access_token');
    }

    public function test_can_crud_book_successfully(): void
    {
        $author = Author::factory()->create(['name' => 'Robert C. Martin']);
        $publisher = Publisher::factory()->create(['name' => 'Prentice Hall']);

        // Create
        $createResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/books', [
                'title' => 'Clean Code',
                'isbn' => '9780132350884',
                'published_year' => 2008,
                'description' => 'Handbook of agile software craftsmanship.',
                'author_id' => $author->id,
                'publisher_id' => $publisher->id,
            ]);

        $createResponse->assertCreated()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::CREATED->value,
                'data' => [
                    'title' => 'Clean Code',
                    'isbn' => '9780132350884',
                    'published_year' => 2008,
                    'author' => ['id' => $author->id, 'name' => 'Robert C. Martin'],
                    'publisher' => ['id' => $publisher->id, 'name' => 'Prentice Hall'],
                ],
            ]);

        $bookId = (int) $createResponse->json('data.id');

        // Show
        $showResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson("/api/books/{$bookId}");

        $showResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'id' => $bookId,
                    'title' => 'Clean Code',
                ],
            ]);

        // Update (keeping same ISBN should succeed due to ignore rule)
        $updateResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson("/api/books/{$bookId}", [
                'title' => 'Clean Code (2nd Printing)',
                'isbn' => '9780132350884',
                'published_year' => 2009,
                'description' => 'Updated description.',
                'author_id' => $author->id,
                'publisher_id' => $publisher->id,
            ]);

        $updateResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
                'data' => [
                    'title' => 'Clean Code (2nd Printing)',
                    'published_year' => 2009,
                ],
            ]);

        // Delete
        $deleteResponse = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/books/{$bookId}");

        $deleteResponse->assertOk()
            ->assertJson([
                'success' => true,
                'code' => ApiCode::OK->value,
            ]);

        $this->assertDatabaseMissing(TableName::BOOKS->value, ['id' => $bookId]);
    }

    public function test_can_filter_search_sort_and_paginate_books(): void
    {
        $authorA = Author::factory()->create();
        $authorB = Author::factory()->create();
        $publisherA = Publisher::factory()->create();
        $publisherB = Publisher::factory()->create();

        Book::factory()->create([
            'title' => 'Distributed Systems Guide',
            'isbn' => '9780000000001',
            'published_year' => 2020,
            'author_id' => $authorA->id,
            'publisher_id' => $publisherA->id,
        ]);
        Book::factory()->create([
            'title' => 'Advanced Distributed Patterns',
            'isbn' => '9780000000002',
            'published_year' => 2018,
            'author_id' => $authorA->id,
            'publisher_id' => $publisherA->id,
        ]);
        Book::factory()->create([
            'title' => 'Unrelated Novel',
            'isbn' => '9780000000003',
            'published_year' => 2022,
            'author_id' => $authorB->id,
            'publisher_id' => $publisherB->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson("/api/books?author_id={$authorA->id}&publisher_id={$publisherA->id}&search=Distributed&sort_by=published_year&sort_order=asc&per_page=1&page=1");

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
            ->assertJsonPath('data.0.title', 'Advanced Distributed Patterns');
    }

    public function test_create_book_validation_fails_with_422(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/books', [
                'title' => '',
                'published_year' => 1200,
                'author_id' => 999999,
                'publisher_id' => 999999,
            ]);

        $response->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'code' => ApiCode::VALIDATION_ERROR->value,
            ])
            ->assertJsonValidationErrors(['title', 'published_year', 'author_id', 'publisher_id']);
    }

    public function test_listing_books_uses_eager_loading_with_zero_n_plus_one_queries(): void
    {
        // Create 15 books each with distinct authors and publishers to expose any N+1 issue
        Book::factory()->count(15)->create();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/books?per_page=15');

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'author' => ['id', 'name'],
                        'publisher' => ['id', 'name'],
                    ],
                ],
            ]);

        // Expected queries:
        // 1. Auth user lookup (JWT guard)
        // 2. Revoked token check (EnsureTokenNotRevoked)
        // 3. COUNT(*) for pagination
        // 4. SELECT books LIMIT 15
        // 5. Eager load authors WHERE id IN (...)
        // 6. Eager load publishers WHERE id IN (...)
        // Total = 6 queries (constant O(1), regardless of 15 books). Without eager loading this would be 36+ queries.
        $this->assertLessThanOrEqual(6, count($queries), 'N+1 query detected when listing books. Queries executed: '.count($queries));
    }

    public function test_search_escapes_like_wildcards_so_percent_does_not_match_all_books(): void
    {
        Book::factory()->count(3)->create(['title' => 'Clean Code']);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/books?search=%');

        $response->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_nextjs_client_simulation_empty_query_params_optional_fields_and_cors_on_errors(): void
    {
        $author = Author::factory()->create();
        $publisher = Publisher::factory()->create();

        // Empty optional fields ("" normalized to null) allow multiple books without ISBN
        $firstCreate = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'Origin' => 'http://127.0.0.1:3000',
        ])->postJson('/api/books', [
            'title' => 'First Book Without ISBN',
            'isbn' => '',
            'published_year' => 2024,
            'description' => '',
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ]);

        $firstCreate->assertCreated()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:3000')
            ->assertJsonPath('data.isbn', null);

        $secondCreate = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'Origin' => 'http://localhost:3000',
        ])->postJson('/api/books', [
            'title' => 'Second Book Without ISBN',
            'isbn' => '',
            'published_year' => 2025,
            'description' => '',
            'author_id' => $author->id,
            'publisher_id' => $publisher->id,
        ]);

        $secondCreate->assertCreated()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        // Empty query params serialized from Next.js filter state work cleanly
        $listResponse = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'Origin' => 'http://localhost:3000',
        ])->getJson('/api/books?search=&author_id=&publisher_id=&sort_by=&sort_order=&page=&per_page=');

        $listResponse->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertJsonCount(2, 'data');

        // Error responses (422 & 409) also include CORS headers so Next.js fetch() can parse response JSON
        $validationError = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'Origin' => 'http://localhost:3000',
        ])->postJson('/api/books', []);

        $validationError->assertUnprocessable()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        $conflictError = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
            'Origin' => 'http://localhost:3000',
        ])->deleteJson("/api/authors/{$author->id}");

        $conflictError->assertConflict()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertJsonPath('code', ApiCode::RESOURCE_IN_USE->value);
    }
}
