<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseCrudService
{
    /**
     * Relations to eager-load on list, detail, create, and update.
     *
     * @var list<string>
     */
    protected array $relations = [];

    /**
     * Extra relations to eager-load only on detail (findById).
     *
     * @var list<string>
     */
    protected array $detailRelations = [];

    /**
     * Relations to count via withCount() without N+1 queries.
     *
     * @var list<string>
     */
    protected array $countRelations = [];

    /**
     * Columns searched when the `search` query parameter is provided.
     *
     * @var list<string>
     */
    protected array $searchable = [];

    protected string $defaultSortField = 'created_at';

    protected string $defaultSortDirection = 'desc';

    public function __construct(protected Model $model) {}

    /**
     * @param  array<string, mixed>  $params
     * @return LengthAwarePaginator<int, Model>
     */
    public function list(array $params = []): LengthAwarePaginator
    {
        $query = $this->model->newQuery();

        if ($this->relations !== []) {
            $query->with($this->relations);
        }

        if ($this->countRelations !== []) {
            $query->withCount($this->countRelations);
        }

        $search = isset($params['search']) ? trim((string) $params['search']) : '';
        if ($search !== '' && $this->searchable !== []) {
            $escapedSearch = addcslashes($search, '%_\\');
            $query->where(function (Builder $subQuery) use ($escapedSearch): void {
                foreach ($this->searchable as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $subQuery->{$method}($column, 'like', "%{$escapedSearch}%");
                }
            });
        }

        $this->applyFilters($query, $params);

        $sortField = (string) ($params['sort_by'] ?? $this->defaultSortField);
        $sortDirection = (string) ($params['sort_order'] ?? $this->defaultSortDirection);
        $query->orderBy($sortField, $sortDirection);

        $primaryKey = $this->model->getKeyName();
        if ($sortField !== $primaryKey) {
            $query->orderBy($primaryKey, $sortDirection);
        }

        $perPage = (int) ($params['per_page'] ?? 10);
        $page = (int) ($params['page'] ?? 1);

        return $query->paginate(perPage: $perPage, page: $page);
    }

    public function findById(int $id): Model
    {
        $query = $this->model->newQuery();

        $relations = array_values(array_unique(array_merge($this->relations, $this->detailRelations)));
        if ($relations !== []) {
            $query->with($relations);
        }

        if ($this->countRelations !== []) {
            $query->withCount($this->countRelations);
        }

        return $query->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Model
    {
        $record = $this->model->newQuery()->create($data);

        if ($this->relations !== []) {
            $record->load($this->relations);
        }

        if ($this->countRelations !== []) {
            $record->loadCount($this->countRelations);
        }

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Model
    {
        $record = $this->model->newQuery()->findOrFail($id);
        $record->update($data);
        $record->refresh();

        if ($this->relations !== []) {
            $record->load($this->relations);
        }

        if ($this->countRelations !== []) {
            $record->loadCount($this->countRelations);
        }

        return $record;
    }

    public function delete(int $id): void
    {
        $record = $this->model->newQuery()->findOrFail($id);
        $record->delete();
    }

    /**
     * Overridable hook for entity-specific query filters.
     *
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyFilters(Builder $query, array $filters): void {}
}
