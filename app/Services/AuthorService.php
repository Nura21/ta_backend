<?php

namespace App\Services;

use App\Exceptions\ResourceInUseException;
use App\Models\Author;
use Illuminate\Database\QueryException;

class AuthorService extends BaseCrudService
{
    protected array $detailRelations = ['books.publisher'];

    protected array $countRelations = ['books'];

    protected array $searchable = ['name', 'bio'];

    public function __construct(Author $author)
    {
        parent::__construct($author);
    }

    public function delete(int $id): void
    {
        /** @var Author $author */
        $author = $this->model->newQuery()->findOrFail($id);

        if ($author->books()->exists()) {
            throw new ResourceInUseException('Cannot delete author because this author still has associated books.');
        }

        try {
            $author->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                throw new ResourceInUseException('Cannot delete author because this author still has associated books.');
            }

            throw $e;
        }
    }
}
