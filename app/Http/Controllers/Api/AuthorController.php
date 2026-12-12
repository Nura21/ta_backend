<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApiCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Author\ListAuthorRequest;
use App\Http\Requests\Author\StoreAuthorRequest;
use App\Http\Requests\Author\UpdateAuthorRequest;
use App\Http\Resources\AuthorResource;
use App\Services\AuthorService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class AuthorController extends Controller
{
    public function __construct(private readonly AuthorService $authorService) {}

    // =========================================================================
    // Swagger / OpenAPI: GET /api/authors
    // =========================================================================
    #[OA\Get(
        path: '/api/authors',
        summary: 'List authors with pagination, search, and sorting',
        security: [['bearerAuth' => []]],
        tags: ['Authors'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string', maxLength: 100)),
            new OA\Parameter(name: 'sort_by', in: 'query', schema: new OA\Schema(type: 'string', enum: ['name', 'birth_date', 'created_at'], default: 'created_at')),
            new OA\Parameter(name: 'sort_order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Authors retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Authors retrieved successfully.'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Author')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function index(ListAuthorRequest $request): JsonResponse
    {
        $paginator = $this->authorService->list($request->validated());

        return $this->paginatedResponse(
            paginator: $paginator,
            items: AuthorResource::collection($paginator->items()),
            message: 'Authors retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: POST /api/authors
    // =========================================================================
    #[OA\Post(
        path: '/api/authors',
        summary: 'Create a new author',
        security: [['bearerAuth' => []]],
        tags: ['Authors'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Tere Liye'),
                    new OA\Property(property: 'bio', type: 'string', maxLength: 2000, nullable: true, example: 'Prolific Indonesian novelist.'),
                    new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true, example: '1979-05-21'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Author created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'CREATED'),
                        new OA\Property(property: 'message', type: 'string', example: 'Author created successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Author'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function store(StoreAuthorRequest $request): JsonResponse
    {
        $author = $this->authorService->create($request->validated());

        return $this->successResponse(
            data: new AuthorResource($author),
            message: 'Author created successfully.',
            code: ApiCode::CREATED
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: GET /api/authors/{id}
    // =========================================================================
    #[OA\Get(
        path: '/api/authors/{id}',
        summary: 'Get author details with books count and books list',
        security: [['bearerAuth' => []]],
        tags: ['Authors'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Author retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Author retrieved successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Author'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Author not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function show(int $id): JsonResponse
    {
        $author = $this->authorService->findById($id);

        return $this->successResponse(
            data: new AuthorResource($author),
            message: 'Author retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: PUT /api/authors/{id}
    // =========================================================================
    #[OA\Put(
        path: '/api/authors/{id}',
        summary: 'Update an existing author',
        security: [['bearerAuth' => []]],
        tags: ['Authors'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Tere Liye'),
                    new OA\Property(property: 'bio', type: 'string', maxLength: 2000, nullable: true),
                    new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true, example: '1979-05-21'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Author updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Author updated successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Author'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Author not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function update(UpdateAuthorRequest $request, int $id): JsonResponse
    {
        $author = $this->authorService->update($id, $request->validated());

        return $this->successResponse(
            data: new AuthorResource($author),
            message: 'Author updated successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: DELETE /api/authors/{id}
    // =========================================================================
    #[OA\Delete(
        path: '/api/authors/{id}',
        summary: 'Delete an author (rejected with 409 if still linked to books)',
        security: [['bearerAuth' => []]],
        tags: ['Authors'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Author deleted successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Author deleted successfully.'),
                        new OA\Property(property: 'data', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Author not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 409, description: 'Author still has books', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function destroy(int $id): JsonResponse
    {
        $this->authorService->delete($id);

        return $this->successResponse(
            data: null,
            message: 'Author deleted successfully.'
        );
    }
}
