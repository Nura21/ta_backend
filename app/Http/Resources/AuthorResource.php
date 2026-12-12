<?php

namespace App\Http\Resources;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @mixin Author
 */
#[OA\Schema(
    schema: 'Author',
    title: 'Author',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Pramoedya Ananta Toer'),
        new OA\Property(property: 'bio', type: 'string', nullable: true, example: 'Indonesian novelist and essayist.'),
        new OA\Property(property: 'birth_date', type: 'string', format: 'date', nullable: true, example: '1925-02-06'),
        new OA\Property(property: 'books_count', type: 'integer', example: 3),
        new OA\Property(property: 'books', type: 'array', items: new OA\Items(ref: '#/components/schemas/Book'), nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]
class AuthorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'bio' => $this->bio,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'books_count' => $this->whenCounted('books'),
            'books' => BookResource::collection($this->whenLoaded('books')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
