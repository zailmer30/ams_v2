<?php

namespace App\Models;

use Database\Factories\AssistanceFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $problem_presented
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Assistance extends Model
{
    /**
     * Description tokens that show extra intake fields. Do not invent values.
     *
     * @var list<string>
     */
    public const DESCRIPTIONS = [
        'hospital',
        'medicine',
        'laboratories',
        'dialysis',
        'burial',
        'fire',
        'disaster',
    ];

    /** @use HasFactory<AssistanceFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'problem_presented',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Intake, $this>
     */
    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class);
    }

    public function isInUse(): bool
    {
        return $this->intakes()->withTrashed()->exists();
    }
}
