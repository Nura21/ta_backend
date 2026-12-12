<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use OpenApi\Attributes as OA;

// =========================================================================
// Swagger / OpenAPI: Global Specification & Shared Schemas
// =========================================================================
#[OA\Info(
    version: '1.0.0',
    title: 'Digital Book Catalog Platform API',
    description: 'REST API backend for managing Books, Authors, and Publishers with JWT authentication and database-backed token revocation.'
)]
#[OA\Server(
    url: '/',
    description: 'Current API Server'
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Provide the JWT access token obtained from POST /api/auth/login or POST /api/auth/register.'
)]
#[OA\Tag(name: 'Auth', description: 'Authentication and JWT session management')]
#[OA\Tag(name: 'Authors', description: 'Author catalog CRUD endpoints')]
#[OA\Tag(name: 'Publishers', description: 'Publisher catalog CRUD endpoints')]
#[OA\Tag(name: 'Books', description: 'Book catalog CRUD endpoints')]
#[OA\Schema(
    schema: 'PaginationMeta',
    title: 'Pagination Meta',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'per_page', type: 'integer', example: 10),
        new OA\Property(property: 'total', type: 'integer', example: 25),
        new OA\Property(property: 'last_page', type: 'integer', example: 3),
    ]
)]
#[OA\Schema(
    schema: 'ErrorResponse',
    title: 'Error Response',
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'code', type: 'string', example: 'VALIDATION_ERROR'),
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(property: 'errors', type: 'object', nullable: true),
    ]
)]
// =========================================================================
// Base Controller
// =========================================================================
abstract class Controller
{
    use ApiResponse;
}
