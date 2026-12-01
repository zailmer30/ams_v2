<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\PageSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;

class IndexUsersRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 15;

    /** @var list<string> */
    public const SORTABLE = ['name', 'email', 'created_at'];

    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => $this->trimmedQuery('search'),
            'role' => $this->trimmedQuery('role'),
            'status' => $this->trimmedQuery('status'),
            'sort' => $this->trimmedQuery('sort'),
            'direction' => $this->trimmedQuery('direction'),
            'per_page' => PageSize::resolve($this->query('per_page'), self::DEFAULT_PER_PAGE),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', 'max:255'],
            'direction' => ['nullable', 'string', 'max:255'],
            'per_page' => ['integer'],
        ];
    }

    /**
     * @return array{search: string, role: string, status: string, per_page: int, sort: string, direction: string}
     */
    public function filters(): array
    {
        $sort = $this->sortColumn();

        return [
            'search' => $this->string('search')->toString(),
            'role' => $this->string('role')->toString(),
            'status' => $this->string('status')->toString(),
            'per_page' => $this->integer('per_page'),
            'sort' => $sort ?? '',
            'direction' => $sort === null ? '' : $this->sortDirection(),
        ];
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function constrain(Builder $query): Builder
    {
        $filters = $this->filters();

        if ($filters['search'] !== '') {
            $like = $this->contains($filters['search']);

            $query->where(function ($query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        if ($filters['role'] !== '') {
            $query->whereHas('roles', function ($query) use ($filters): void {
                $query->where('key', $filters['role']);
            });
        }

        if ($filters['status'] !== '') {
            match ($filters['status']) {
                'active' => $query->whereNull('deactivated_at'),
                'deactivated' => $query->whereNotNull('deactivated_at'),
                default => $query->whereRaw('0 = 1'),
            };
        }

        return $query;
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function order(Builder $query): Builder
    {
        $sort = $this->sortColumn();

        if ($sort === null) {
            return $query->orderBy('name');
        }

        return match ($sort) {
            'email' => $query->orderBy('email', $this->sortDirection()),
            'created_at' => $query->orderBy('created_at', $this->sortDirection()),
            default => $query->orderBy('name', $this->sortDirection()),
        };
    }

    private function sortColumn(): ?string
    {
        $sort = $this->string('sort')->toString();

        return in_array($sort, self::SORTABLE, true) ? $sort : null;
    }

    /**
     * @return 'asc'|'desc'
     */
    private function sortDirection(): string
    {
        if (strtolower($this->string('direction')->toString()) === 'desc') {
            return 'desc';
        }

        return 'asc';
    }

    private function trimmedQuery(string $key): string
    {
        return trim((string) $this->query($key, ''));
    }

    private function contains(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }
}
