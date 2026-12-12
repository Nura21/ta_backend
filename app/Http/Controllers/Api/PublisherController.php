<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApiCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Publisher\ListPublisherRequest;
use App\Http\Requests\Publisher\StorePublisherRequest;
use App\Http\Requests\Publisher\UpdatePublisherRequest;
use App\Http\Resources\PublisherResource;
use App\Services\PublisherService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class PublisherController extends Controller
{
    public function __construct(private readonly PublisherService $publisherService) {}

    // =========================================================================
    // Swagger / OpenAPI: GET /api/publishers
    // =========================================================================
    #[OA\Get(
        path: '/api/publishers',
        summary: 'List publishers with pagination, search, and sorting',
        security: [['bearerAuth' => []]],
        tags: ['Publishers'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 10)),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string', maxLength: 100)),
            new OA\Parameter(name: 'sort_by', in: 'query', schema: new OA\Schema(type: 'string', enum: ['name', 'created_at'], default: 'created_at')),
            new OA\Parameter(name: 'sort_order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Publishers retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Publishers retrieved successfully.'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Publisher')),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function index(ListPublisherRequest $request): JsonResponse
    {
        $paginator = $this->publisherService->list($request->validated());

        return $this->paginatedResponse(
            paginator: $paginator,
            items: PublisherResource::collection($paginator->items()),
            message: 'Publishers retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: POST /api/publishers
    // =========================================================================
    #[OA\Post(
        path: '/api/publishers',
        summary: 'Create a new publisher',
        security: [['bearerAuth' => []]],
        tags: ['Publishers'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Mizan Pustaka'),
                    new OA\Property(property: 'address', type: 'string', maxLength: 1000, nullable: true, example: 'Jl. Cinambo No. 135, Bandung'),
                    new OA\Property(property: 'website', type: 'string', format: 'uri', maxLength: 255, nullable: true, example: 'https://mizan.com'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Publisher created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'CREATED'),
                        new OA\Property(property: 'message', type: 'string', example: 'Publisher created successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Publisher'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function store(StorePublisherRequest $request): JsonResponse
    {
        $publisher = $this->publisherService->create($request->validated());

        return $this->successResponse(
            data: new PublisherResource($publisher),
            message: 'Publisher created successfully.',
            code: ApiCode::CREATED
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: GET /api/publishers/{id}
    // =========================================================================
    #[OA\Get(
        path: '/api/publishers/{id}',
        summary: 'Get publisher details with books count and books list',
        security: [['bearerAuth' => []]],
        tags: ['Publishers'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Publisher retrieved successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Publisher retrieved successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Publisher'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Publisher not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function show(int $id): JsonResponse
    {
        $publisher = $this->publisherService->findById($id);

        return $this->successResponse(
            data: new PublisherResource($publisher),
            message: 'Publisher retrieved successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: PUT /api/publishers/{id}
    // =========================================================================
    #[OA\Put(
        path: '/api/publishers/{id}',
        summary: 'Update an existing publisher',
        security: [['bearerAuth' => []]],
        tags: ['Publishers'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', maxLength: 150, example: 'Mizan Pustaka'),
                    new OA\Property(property: 'address', type: 'string', maxLength: 1000, nullable: true),
                    new OA\Property(property: 'website', type: 'string', format: 'uri', maxLength: 255, nullable: true, example: 'https://mizan.com'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Publisher updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Publisher updated successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/Publisher'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Publisher not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function update(UpdatePublisherRequest $request, int $id): JsonResponse
    {
        $publisher = $this->publisherService->update($id, $request->validated());

        return $this->successResponse(
            data: new PublisherResource($publisher),
            message: 'Publisher updated successfully.'
        );
    }

    // =========================================================================
    // Swagger / OpenAPI: DELETE /api/publishers/{id}
    // =========================================================================
    #[OA\Delete(
        path: '/api/publishers/{id}',
        summary: 'Delete a publisher (rejected with 409 if still linked to books)',
        security: [['bearerAuth' => []]],
        tags: ['Publishers'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Publisher deleted successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'code', type: 'string', example: 'OK'),
                        new OA\Property(property: 'message', type: 'string', example: 'Publisher deleted successfully.'),
                        new OA\Property(property: 'data', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthenticated', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 404, description: 'Publisher not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 409, description: 'Publisher still has books', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    // --- Controller Method ---
    public function destroy(int $id): JsonResponse
    {
        $this->publisherService->delete($id);

        return $this->successResponse(
            data: null,
            message: 'Publisher deleted successfully.'
        );
    }
}
