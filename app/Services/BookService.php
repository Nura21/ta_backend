<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;

class BookService extends BaseCrudService
{
    protected array $relations = ['author', 'publisher'];

    protected array $searchable = ['title', 'isbn'];

    public function __construct(Book $book)
    {
        parent::__construct($book);
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['author_id']) && $filters['author_id'] !== '') {
            $query->where('author_id', (int) $filters['author_id']);
        }

        if (isset($filters['publisher_id']) && $filters['publisher_id'] !== '') {
            $query->where('publisher_id', (int) $filters['publisher_id']);
        }
    }
}
