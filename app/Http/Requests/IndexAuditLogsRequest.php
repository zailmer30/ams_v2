<?php

namespace App\Http\Requests;

use App\Models\AuditLog;
use App\Support\PageSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class IndexAuditLogsRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 25;

    /** @var list<string> */
    public const SORTABLE = ['created_at'];

    public function authorize(): bool
    {
        return $this->user()?->can('audit.view') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => $this->trimmedQuery('search'),
            'action' => $this->trimmedQuery('action'),
            'actor' => $this->trimmedQuery('actor'),
            'subject_type' => $this->trimmedQuery('subject_type'),
            'from' => $this->nullableDateQuery('from'),
            'to' => $this->nullableDateQuery('to'),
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
            'action' => ['nullable', 'string', 'max:255'],
            'actor' => ['nullable', 'string', 'max:255'],
            'subject_type' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', 'string', 'max:255'],
            'direction' => ['nullable', 'string', 'max:255'],
            'per_page' => ['integer'],
        ];
    }

    /**
     * @return array{search: string, action: string, actor: string, subject_type: string, from: string, to: string, per_page: int, sort: string, direction: string}
     */
    public function filters(): array
    {
        $sort = $this->sortColumn();

        return [
            'search' => $this->string('search')->toString(),
            'action' => $this->string('action')->toString(),
            'actor' => $this->string('actor')->toString(),
            'subject_type' => $this->string('subject_type')->toString(),
            'from' => $this->nullableString('from'),
            'to' => $this->nullableString('to'),
            'per_page' => $this->integer('per_page'),
            'sort' => $sort ?? '',
            'direction' => $sort === null ? '' : $this->sortDirection(),
        ];
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function constrain(Builder $query): Builder
    {
        $filters = $this->filters();

        if ($filters['search'] !== '') {
            $like = $this->contains($filters['search']);
            $needle = mb_strtolower($filters['search']);

            $query->where(function ($query) use ($like, $needle): void {
                $query->where('action', 'like', $like)
                    ->orWhere('subject_type', 'like', $like)
                    ->orWhere('subject_id', 'like', $like)
                    ->orWhereHas('actor', function ($query) use ($like): void {
                        $query->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });

                if (str_contains('system', $needle)) {
                    $query->orWhereNull('actor_id');
                }
            });
        }

        if ($filters['action'] !== '') {
            $query->where('action', $filters['action']);
        }

        if ($filters['actor'] !== '') {
            if (Str::isUlid($filters['actor'])) {
                $query->where('actor_id', strtolower($filters['actor']));
            } else {
                $query->whereRaw('0 = 1');
            }
        }

        if ($filters['subject_type'] !== '') {
            $query->whereIn('subject_type', $this->matchingSubjectTypes($filters['subject_type']));
        }

        if ($filters['from'] !== '') {
            $query->where(
                'created_at',
                '>=',
                Carbon::parse($filters['from'], 'Asia/Manila')->startOfDay(),
            );
        }

        if ($filters['to'] !== '') {
            $query->where(
                'created_at',
                '<=',
                Carbon::parse($filters['to'], 'Asia/Manila')->endOfDay(),
            );
        }

        return $query;
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function order(Builder $query): Builder
    {
        $sort = $this->sortColumn();

        if ($sort === null) {
            return $query->latest();
        }

        return $query->orderBy('created_at', $this->sortDirection());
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

    private function nullableDateQuery(string $key): ?string
    {
        $value = $this->trimmedQuery($key);

        return $value === '' ? null : $value;
    }

    private function nullableString(string $key): string
    {
        $value = $this->input($key);

        return is_string($value) ? $value : '';
    }

    private function contains(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }

    /**
     * @return list<string>
     */
    private function matchingSubjectTypes(string $subjectType): array
    {
        $matches = [];

        foreach (AuditLog::query()->distinct()->pluck('subject_type') as $stored) {
            if (! is_string($stored)) {
                continue;
            }

            if ($stored === $subjectType || class_basename($stored) === $subjectType) {
                $matches[] = $stored;
            }
        }

        return $matches;
    }
}
