<?php

namespace App\Http\Requests;

use App\Enums\IntakeStatus;
use App\Models\Intake;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class IndexReportsRequest extends IndexIntakesRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('reports.view');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'assistance_id' => trim((string) $this->query('assistance_id', '')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'assistance_id' => ['nullable', 'string', 'max:26'],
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
     *     direction: string,
     *     assistance_id: string
     * }
     */
    public function filters(): array
    {
        return [
            ...parent::filters(),
            'assistance_id' => $this->string('assistance_id')->toString(),
        ];
    }

    /**
     * Drafts have no control number and never print.
     * Assistance narrows the list, the status tabs, and the type totals.
     *
     * @param  Builder<Intake>  $query
     * @return Builder<Intake>
     */
    public function constrain(Builder $query, bool $withStatus = true): Builder
    {
        $query->where('intakes.status', '!=', IntakeStatus::Draft->value);

        $query = parent::constrain($query, $withStatus);

        $assistanceId = $this->filters()['assistance_id'];

        if ($assistanceId === '') {
            return $query;
        }

        if (! Str::isUlid($assistanceId)) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where('intakes.assistance_id', strtolower($assistanceId));
    }
}
