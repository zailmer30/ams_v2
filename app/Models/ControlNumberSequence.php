<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Per-(intake_type, year) control-number counter.
 *
 * @property string $id
 * @property string $intake_type
 * @property int $year
 * @property int $last_value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ControlNumberSequence extends Model
{
    use HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'intake_type',
        'year',
        'last_value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_value' => 'integer',
        ];
    }
}
