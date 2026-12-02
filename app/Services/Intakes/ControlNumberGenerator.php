<?php

namespace App\Services\Intakes;

use App\Enums\IntakeType;
use App\Models\ControlNumberSequence;
use App\Models\Intake;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Assigns PREFIX-YEAR-##### control numbers on first submit only.
 *
 * Concurrency: insertOrIgnore the (intake_type, year) row, then increment
 * last_value under SELECT ... FOR UPDATE so MySQL 8 and SQLite agree. The
 * unique index on intakes.control_number is the backstop.
 */
class ControlNumberGenerator
{
    public function assign(Intake $intake): string
    {
        $type = $intake->intake_type;

        if (! $type instanceof IntakeType) {
            throw ValidationException::withMessages([
                'intake_type' => 'An intake type is required before a control number can be assigned.',
            ]);
        }

        $year = $this->currentYear();

        ControlNumberSequence::query()->insertOrIgnore([
            'id' => strtolower((string) Str::ulid()),
            'intake_type' => $type->value,
            'year' => $year,
            'last_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = ControlNumberSequence::query()
            ->where('intake_type', $type->value)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();

        $sequence->last_value++;
        $sequence->save();

        return $this->format($type, $year, $sequence->last_value);
    }

    public function format(IntakeType $type, int $year, int $value): string
    {
        $format = (string) config('intakes.control_number_format', '{prefix}-{year}-{sequence}');
        $prefixes = config('intakes.control_number_prefixes', []);
        $prefix = is_array($prefixes) ? (string) ($prefixes[$type->value] ?? 'MED') : 'MED';

        return strtr($format, [
            '{prefix}' => $prefix,
            '{year}' => (string) $year,
            '{sequence}' => str_pad((string) $value, 5, '0', STR_PAD_LEFT),
        ]);
    }

    /**
     * Calendar year for a new control number, in intakes.timezone.
     */
    public function currentYear(): int
    {
        $timezone = (string) config('intakes.timezone', 'Asia/Manila');

        return (int) now()->timezone($timezone)->year;
    }
}
