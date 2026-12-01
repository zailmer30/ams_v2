<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class LookupQuery
{
    public function __construct(
        public readonly string $search,
        public readonly string $status,
        public readonly int $perPage,
        public readonly string $sort,
        public readonly string $direction,
    ) {}

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     * @return Builder<TModel>
     */
    public function constrain(Builder $query, array $columns): Builder
    {
        if ($this->search !== '' && $columns !== []) {
            $like = '%'.addcslashes($this->search, '\\%_').'%';

            $query->where(function (Builder $query) use ($like, $columns): void {
                foreach ($columns as $index => $column) {
                    if ($index === 0) {
                        $query->where($column, 'like', $like);
                    } else {
                        $query->orWhere($column, 'like', $like);
                    }
                }
            });
        }

        if ($this->status !== '') {
            match ($this->status) {
                'active' => $query->where('is_active', true),
                'deactivated' => $query->where('is_active', false),
                default => $query->whereRaw('0 = 1'),
            };
        }

        return $query;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $sortable
     * @return Builder<TModel>
     */
    public function order(Builder $query, array $sortable, string $default): Builder
    {
        $sort = in_array($this->sort, $sortable, true) ? $this->sort : $default;
        $direction = $this->sort !== '' && $this->direction === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($sort, $direction)->orderBy('id');
    }
}
