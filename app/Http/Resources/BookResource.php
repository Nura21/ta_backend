<?php

namespace App\Http\Resources;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @mixin Book
 */
#[OA\Schema(
    schema: 'Book',
    title: 'Book',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Bumi Manusia'),
        new OA\Property(property: 'isbn', type: 'string', nullable: true, example: '9789799731234'),
        new OA\Property(property: 'published_year', type: 'integer', example: 1980),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'The first book of the Buru Quartet.'),
        new OA\Property(property: 'author_id', type: 'integer', example: 1),
        new OA\Property(property: 'publisher_id', type: 'integer', example: 1),
        new OA\Property(property: 'author', ref: '#/components/schemas/Author', nullable: true),
        new OA\Property(property: 'publisher', ref: '#/components/schemas/Publisher', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', nullable: true),
    ]
)]
class BookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'isbn' => $this->isbn,
            'published_year' => $this->published_year,
            'description' => $this->description,
            'author_id' => $this->author_id,
            'publisher_id' => $this->publisher_id,
            'author' => new AuthorResource($this->whenLoaded('author')),
            'publisher' => new PublisherResource($this->whenLoaded('publisher')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
