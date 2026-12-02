<?php

namespace App\Models;

use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use Carbon\CarbonInterface;
use Database\Factories\IntakeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Assistance intake.
 *
 * `beneficiary_id` is nullable: when the client is also the beneficiary the
 * column is null (relationship is implicitly `self`). A separate beneficiary
 * row is stored only when the assistance is for someone else.
 *
 * @property string $id
 * @property string|null $control_number
 * @property IntakeType|null $intake_type
 * @property IntakeSource|null $intake_source
 * @property string $client_id
 * @property string|null $beneficiary_id
 * @property string|null $assistance_id
 * @property string|null $fund_source_id
 * @property string|null $payee_id
 * @property string|null $barangay_id
 * @property string|null $assistance_amount
 * @property IntakeStatus $status
 * @property CarbonInterface|null $approved_at
 * @property string|null $material_assistance
 * @property string|null $psychosocial_support
 * @property string|null $referral
 * @property string|null $disability
 * @property list<string>|array<string, mixed>|null $sub_category
 * @property list<string>|array<string, mixed>|null $intake_record
 * @property array<string, mixed>|null $details
 * @property string $processed_by
 * @property string|null $reviewed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Intake extends Model
{
    /** @use HasFactory<IntakeFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'control_number',
        'intake_type',
        'intake_source',
        'client_id',
        'beneficiary_id',
        'assistance_id',
        'fund_source_id',
        'payee_id',
        'barangay_id',
        'assistance_amount',
        'status',
        'approved_at',
        'material_assistance',
        'psychosocial_support',
        'referral',
        'disability',
        'sub_category',
        'intake_record',
        'details',
        'processed_by',
        'reviewed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intake_type' => IntakeType::class,
            'intake_source' => IntakeSource::class,
            'status' => IntakeStatus::class,
            'assistance_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'sub_category' => 'array',
            'intake_record' => 'array',
            'details' => 'array',
        ];
    }

    public function clientIsBeneficiary(): bool
    {
        return $this->beneficiary_id === null;
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Beneficiary, $this>
     */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    /**
     * @return BelongsTo<Assistance, $this>
     */
    public function assistance(): BelongsTo
    {
        return $this->belongsTo(Assistance::class);
    }

    /**
     * @return BelongsTo<FundSource, $this>
     */
    public function fundSource(): BelongsTo
    {
        return $this->belongsTo(FundSource::class);
    }

    /**
     * @return BelongsTo<Payee, $this>
     */
    public function payee(): BelongsTo
    {
        return $this->belongsTo(Payee::class);
    }

    /**
     * @return BelongsTo<Barangay, $this>
     */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<FamilyMember, $this>
     */
    public function familyMembers(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    /**
     * @return HasMany<IntakeStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(IntakeStatusHistory::class);
    }
}
