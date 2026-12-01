<?php

namespace App\Http\Requests;

use App\Support\LookupQuery;
use App\Support\PageSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

abstract class LookupIndexRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 15;

    abstract protected function permission(): string;

    /**
     * @return list<string>
     */
    abstract protected function sortable(): array;

    /**
     * @return list<string>
     */
    abstract protected function searchColumns(): array;

    abstract protected function defaultSort(): string;

    public function authorize(): bool
    {
        return $this->user()?->can($this->permission()) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => trim((string) $this->query('search', '')),
            'status' => trim((string) $this->query('status', '')),
            'sort' => trim((string) $this->query('sort', '')),
            'direction' => trim((string) $this->query('direction', '')),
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
            'status' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', 'max:255'],
            'direction' => ['nullable', 'string', 'max:255'],
            'per_page' => ['integer'],
        ];
    }

    /**
     * @return array{search: string, status: string, per_page: int, sort: string, direction: string}
     */
    public function filters(): array
    {
        $sort = $this->sortColumn();

        return [
            'search' => $this->string('search')->toString(),
            'status' => $this->string('status')->toString(),
            'per_page' => $this->integer('per_page'),
            'sort' => $sort ?? '',
            'direction' => $sort === null ? '' : $this->sortDirection(),
        ];
    }

    public function lookupQuery(): LookupQuery
    {
        $filters = $this->filters();

        return new LookupQuery(
            $filters['search'],
            $filters['status'],
            $filters['per_page'],
            $filters['sort'],
            $filters['direction'],
        );
    }

    /**
     * @return list<string>
     */
    public function columns(): array
    {
        return $this->searchColumns();
    }

    public function defaultColumn(): string
    {
        return $this->defaultSort();
    }

    /**
     * @return list<string>
     */
    public function sortColumns(): array
    {
        return $this->sortable();
    }

    private function sortColumn(): ?string
    {
        $sort = $this->string('sort')->toString();

        return in_array($sort, $this->sortable(), true) ? $sort : null;
    }

    /**
     * @return 'asc'|'desc'
     */
    private function sortDirection(): string
    {
        return strtolower($this->string('direction')->toString()) === 'desc' ? 'desc' : 'asc';
    }
}
