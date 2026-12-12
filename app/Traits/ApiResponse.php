<?php

namespace App\Traits;

use App\Enums\ApiCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

trait ApiResponse
{
    protected function successResponse(
        mixed $data = null,
        ?string $message = null,
        ApiCode $code = ApiCode::OK
    ): JsonResponse {
        $payload = [
            'success' => true,
            'code' => $code->value,
            'message' => $message ?? $code->message(),
            'data' => $data,
        ];

        return response()->json($payload, $code->httpStatus());
    }

    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        ResourceCollection|array $items,
        ?string $message = null,
        ApiCode $code = ApiCode::OK
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'code' => $code->value,
            'message' => $message ?? $code->message(),
            'data' => $items instanceof ResourceCollection ? $items->resolve() : $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ], $code->httpStatus());
    }

    protected function errorResponse(
        ApiCode $code,
        ?string $message = null,
        mixed $errors = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'code' => $code->value,
            'message' => $message ?? $code->message(),
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $code->httpStatus());
    }
}
