<?php

namespace App\Http\Resources;

use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @mixin Publisher
 */
#[OA\Schema(
    schema: 'Publisher',
    title: 'Publisher',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Gramedia Pustaka Utama'),
        new OA\Property(property: 'address', type: 'string', nullable: true, example: 'Jl. Palmerah Barat No. 29-37, Jakarta'),
        new OA\Property(property: 'website', type: 'string', format: 'uri', nullable: true, example: 'https://gpu.id'),
        new OA\Property(property: 'books_count', type: 'integer', example: 3),
        new OA\Property(property: 'books', type: 'array', items: new OA\Items(ref: '#/components/schemas/Book'), nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]
class PublisherResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'website' => $this->website,
            'books_count' => $this->whenCounted('books'),
            'books' => BookResource::collection($this->whenLoaded('books')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
