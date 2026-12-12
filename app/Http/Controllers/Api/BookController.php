<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApiCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Book\ListBookRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class BookController extends Controller
{
    public function __construct(private readonly BookService $bookService) {}

    // =========================================================================
    // Swagger / OpenAPI: GET /api/books
    // =========================================================================
    #[OA\Get(
        path: '/api/books',
        summary: 'List books with pagination, search, filters, and sorting',
        security: [['bearerAuth' => []]],
        tags: ['Books'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
            new OA\Parameter(name: 'search', in: 'query', description: 'Search by title or ISBN', schema: new OA\Schema(type: 'string', maxLength: 100)),
            new OA\Parameter(name: 'author_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'publisher_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'sort_by', in: 'query', schema: new OA\Schema(type: 'string', enum: ['title', 'published_year', 'created_at'], default: 'created_at')),
            new OA\Parameter(name: 'sort_order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Books retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Books retrieved successfully.'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Book')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function index(ListBookRequest $request): JsonResponse
    {
        $paginator = $this->bookService->list($request->validated());

        return $this->paginatedResponse(
            paginator: $paginator,
            items: BookResource::collection($paginator->items()),
            message: 'Books retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: POST /api/books
    // =========================================================================
    #[OA\Post(
        path: '/api/books',
        summary: 'Create a new book',
        security: [['bearerAuth' => []]],
        tags: ['Books'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'published_year', 'author_id', 'publisher_id'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 200, example: 'Rumah Kaca'),
                    new OA\Property(property: 'isbn', type: 'string', maxLength: 20, nullable: true, example: '9789799731265'),
                    new OA\Property(property: 'published_year', type: 'integer', minimum: 1450, example: 1988),
                    new OA\Property(property: 'description', type: 'string', maxLength: 5000, nullable: true, example: 'The final novel of the Buru Quartet.'),
                    new OA\Property(property: 'author_id', type: 'integer', example: 1),
                    new OA\Property(property: 'publisher_id', type: 'integer', example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Book created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'CREATED'),
                        new OA\Property(property: 'message', type: 'string', example: 'Book created successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Book'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->bookService->create($request->validated());

        return $this->successResponse(
            data: new BookResource($book),
            message: 'Book created successfully.',
            code: ApiCode::CREATED
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: GET /api/books/{id}
    // =========================================================================
    #[OA\Get(
        path: '/api/books/{id}',
        summary: 'Get book details with author and publisher',
        security: [['bearerAuth' => []]],
        tags: ['Books'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Book retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Book retrieved successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Book'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Book not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function show(int $id): JsonResponse
    {
        $book = $this->bookService->findById($id);

        return $this->successResponse(
            data: new BookResource($book),
            message: 'Book retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: PUT /api/books/{id}
    // =========================================================================
    #[OA\Put(
        path: '/api/books/{id}',
        summary: 'Update an existing book',
        security: [['bearerAuth' => []]],
        tags: ['Books'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'published_year', 'author_id', 'publisher_id'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 200, example: 'Rumah Kaca (Revised Edition)'),
                    new OA\Property(property: 'isbn', type: 'string', maxLength: 20, nullable: true, example: '9789799731265'),
                    new OA\Property(property: 'published_year', type: 'integer', minimum: 1450, example: 1988),
                    new OA\Property(property: 'description', type: 'string', maxLength: 5000, nullable: true),
                    new OA\Property(property: 'author_id', type: 'integer', example: 1),
                    new OA\Property(property: 'publisher_id', type: 'integer', example: 1),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Book updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Book updated successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Book'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Book not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function update(UpdateBookRequest $request, int $id): JsonResponse
    {
        $book = $this->bookService->update($id, $request->validated());

        return $this->successResponse(
            data: new BookResource($book),
            message: 'Book updated successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: DELETE /api/books/{id}
    // =========================================================================
    #[OA\Delete(
        path: '/api/books/{id}',
        summary: 'Delete a book',
        security: [['bearerAuth' => []]],
        tags: ['Books'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Book deleted successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Book deleted successfully.'),
                        new OA\Property(property: 'data', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Book not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function destroy(int $id): JsonResponse
    {
        $this->bookService->delete($id);

        return $this->successResponse(
            data: null,
            message: 'Book deleted successfully.'
        );
    }
}
