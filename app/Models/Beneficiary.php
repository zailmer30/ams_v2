<?php

namespace App\Models;

use App\Casts\EncryptedDate;
use Carbon\CarbonInterface;
use Database\Factories\BeneficiaryFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $last_name
 * @property string $first_name
 * @property string|null $middle_name
 * @property string|null $suffix
 * @property string $barangay_id
 * @property string|null $street
 * @property string|null $contact_number
 * @property CarbonInterface|null $birthdate
 * @property string $civil_status
 * @property string $gender
 * @property string|null $occupation
 * @property string $relationship
 * @property string|null $beneficiary_earnings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Beneficiary extends Model
{
    /** @use HasFactory<BeneficiaryFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'last_name',
        'first_name',
        'middle_name',
        'suffix',
        'barangay_id',
        'street',
        'contact_number',
        'birthdate',
        'civil_status',
        'gender',
        'occupation',
        'relationship',
        'beneficiary_earnings',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contact_number' => 'encrypted',
            'birthdate' => EncryptedDate::class,
            'beneficiary_earnings' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Barangay, $this>
     */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /**
     * @return HasMany<Intake, $this>
     */
    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class);
    }
}
