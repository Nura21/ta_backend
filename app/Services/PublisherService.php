<?php

namespace App\Services;

use App\Exceptions\ResourceInUseException;
use App\Models\Publisher;
use Illuminate\Database\QueryException;

class PublisherService extends BaseCrudService
{
    protected array $detailRelations = ['books.author'];

    protected array $countRelations = ['books'];

    protected array $searchable = ['name', 'address'];

    public function __construct(Publisher $publisher)
    {
        parent::__construct($publisher);
    }

    public function delete(int $id): void
    {
        /** @var Publisher $publisher */
        $publisher = $this->model->newQuery()->findOrFail($id);

        if ($publisher->books()->exists()) {
            throw new ResourceInUseException('Cannot delete publisher because this publisher still has associated books.');
        }

        try {
            $publisher->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                throw new ResourceInUseException('Cannot delete publisher because this publisher still has associated books.');
            }

            throw $e;
        }
    }
}
