<?php

namespace App\Http\Requests;

use App\Enums\IntakeStatus;
use App\Models\Intake;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class IndexReportsRequest extends IndexIntakesRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('reports.view');
    }

    /**
     * Drafts have no control number and never print.
     *
     * @param  Builder<Intake>  $query
     * @return Builder<Intake>
     */
    public function constrain(Builder $query, bool $withStatus = true): Builder
    {
        $query->where('intakes.status', '!=', IntakeStatus::Draft->value);

        return parent::constrain($query, $withStatus);
    }
}
