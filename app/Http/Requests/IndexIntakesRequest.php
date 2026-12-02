<?php

namespace App\Http\Requests;

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Client;
use App\Models\Intake;
use App\Models\User;
use App\Support\PageSize;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class IndexIntakesRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 15;

    /** @var list<string> */
    public const SORTABLE = ['control_number', 'client', 'amount', 'created_at', 'status'];

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', Intake::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => $this->trimmedQuery('search'),
            'status' => $this->normalizeStatus($this->trimmedQuery('status')),
            'type' => $this->trimmedQuery('type'),
            'municipality_id' => $this->trimmedQuery('municipality_id'),
            'fund_source_id' => $this->trimmedQuery('fund_source_id'),
            'date_from' => $this->trimmedQuery('date_from'),
            'date_to' => $this->trimmedQuery('date_to'),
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
            'status' => ['nullable', 'string', 'max:32'],
            'type' => ['nullable', 'string', 'max:32'],
            'municipality_id' => ['nullable', 'string', 'max:26'],
            'fund_source_id' => ['nullable', 'string', 'max:26'],
            'date_from' => ['nullable', 'string', 'max:10'],
            'date_to' => ['nullable', 'string', 'max:10'],
            'sort' => ['nullable', 'string', 'max:32'],
            'direction' => ['nullable', 'string', 'max:4'],
            'per_page' => ['integer'],
        ];
    }

    /**
     * @return array{
     *     search: string,
     *     status: string,
     *     type: string,
     *     municipality_id: string,
     *     fund_source_id: string,
     *     date_from: string,
     *     date_to: string,
     *     per_page: int,
     *     sort: string,
     *     direction: string
     * }
     */
    public function filters(): array
    {
        $sort = $this->sortColumn();

        return [
            'search' => $this->string('search')->toString(),
            'status' => $this->string('status')->toString(),
            'type' => $this->string('type')->toString(),
            'municipality_id' => $this->string('municipality_id')->toString(),
            'fund_source_id' => $this->string('fund_source_id')->toString(),
            'date_from' => $this->string('date_from')->toString(),
            'date_to' => $this->string('date_to')->toString(),
            'per_page' => $this->integer('per_page'),
            'sort' => $sort ?? '',
            'direction' => $sort === null ? '' : $this->sortDirection(),
        ];
    }

    /**
     * @param  Builder<Intake>  $query
     * @return Builder<Intake>
     */
    public function constrain(Builder $query, bool $withStatus = true): Builder
    {
        $filters = $this->filters();

        if ($filters['search'] !== '') {
            $like = '%'.addcslashes($filters['search'], '\\%_').'%';

            $query->where(function (Builder $inner) use ($like): void {
                $inner->where('control_number', 'like', $like)
                    ->orWhereHas('client', function (Builder $client) use ($like): void {
                        $client->where('last_name', 'like', $like)
                            ->orWhere('first_name', 'like', $like)
                            ->orWhere('middle_name', 'like', $like);
                    });
            });
        }

        if ($filters['type'] !== '') {
            $type = IntakeType::tryFrom($filters['type']);

            if (! $type instanceof IntakeType) {
                return $query->whereRaw('0 = 1');
            }

            $query->where('intake_type', $type->value);
        }

        if ($filters['municipality_id'] !== '') {
            if (! Str::isUlid($filters['municipality_id'])) {
                return $query->whereRaw('0 = 1');
            }

            $municipalityId = strtolower($filters['municipality_id']);
            $query->whereHas('barangay', function (Builder $barangay) use ($municipalityId): void {
                $barangay->where('municipality_id', $municipalityId);
            });
        }

        if ($filters['fund_source_id'] !== '') {
            if (! Str::isUlid($filters['fund_source_id'])) {
                return $query->whereRaw('0 = 1');
            }

            $query->where('fund_source_id', strtolower($filters['fund_source_id']));
        }

        if (! $this->applyDates($query, $filters['date_from'], $filters['date_to'])) {
            return $query->whereRaw('0 = 1');
        }

        if ($withStatus && $filters['status'] !== '') {
            $status = IntakeStatus::tryFrom($filters['status']);

            if (! $status instanceof IntakeStatus) {
                return $query->whereRaw('0 = 1');
            }

            $query->where('status', $status->value);
        }

        return $query;
    }

    /**
     * @param  Builder<Intake>  $query
     * @return Builder<Intake>
     */
    public function order(Builder $query): Builder
    {
        $sort = $this->sortColumn();
        $direction = $this->sortDirection();

        if ($sort === null) {
            return $query->orderByDesc('intakes.created_at')->orderByDesc('intakes.id');
        }

        $ordered = match ($sort) {
            'control_number' => $query->orderBy('intakes.control_number', $direction),
            'client' => $query
                ->orderBy(Client::query()->select('last_name')->whereColumn('clients.id', 'intakes.client_id'), $direction)
                ->orderBy(Client::query()->select('first_name')->whereColumn('clients.id', 'intakes.client_id'), $direction),
            'amount' => $query->orderBy('intakes.assistance_amount', $direction),
            'status' => $query->orderBy('intakes.status', $direction),
            default => $query->orderBy('intakes.created_at', $direction),
        };

        return $ordered->orderBy('intakes.id', $direction);
    }

    /**
     * @param  Builder<Intake>  $query
     */
    private function applyDates(Builder $query, string $from, string $to): bool
    {
        if ($from === '' && $to === '') {
            return true;
        }

        $start = $this->bound($from, false);
        $end = $this->bound($to, true);

        if (($from !== '' && ! $start instanceof CarbonInterface) || ($to !== '' && ! $end instanceof CarbonInterface)) {
            return false;
        }

        if ($start instanceof CarbonInterface && $end instanceof CarbonInterface && $start->greaterThan($end)) {
            return false;
        }

        if ($start instanceof CarbonInterface) {
            $query->where('intakes.created_at', '>=', $start);
        }

        if ($end instanceof CarbonInterface) {
            $query->where('intakes.created_at', '<=', $end);
        }

        return true;
    }

    private function bound(string $value, bool $end): ?CarbonInterface
    {
        if ($value === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $day = Carbon::createFromFormat('Y-m-d', $value, $this->timezone());

        if (! $day instanceof CarbonInterface || $day->format('Y-m-d') !== $value) {
            return null;
        }

        $bound = $end ? $day->endOfDay() : $day->startOfDay();

        return $bound->utc();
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
        return strtolower($this->string('direction')->toString()) === 'desc' ? 'desc' : 'asc';
    }

    private function normalizeStatus(string $status): string
    {
        return $status === 'all' ? '' : $status;
    }

    private function trimmedQuery(string $key): string
    {
        return trim((string) $this->query($key, ''));
    }

    private function timezone(): string
    {
        return (string) config('intakes.timezone', 'Asia/Manila');
    }
}
