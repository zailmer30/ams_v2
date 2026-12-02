<?php

namespace App\Models;

use Database\Factories\FamilyMemberFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $intake_id
 * @property string $name
 * @property string|null $gender
 * @property string|null $civil_status
 * @property string|null $relationship
 * @property string|null $education
 * @property string|null $occupation
 * @property string|null $income
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class FamilyMember extends Model
{
    /** @use HasFactory<FamilyMemberFactory> */
    use HasFactory, HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'intake_id',
        'name',
        'gender',
        'civil_status',
        'relationship',
        'education',
        'occupation',
        'income',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'income' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Intake, $this>
     */
    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }
}
