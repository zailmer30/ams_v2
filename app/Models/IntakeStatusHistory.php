<?php

namespace App\Models;

use App\Enums\IntakeStatus;
use Database\Factories\IntakeStatusHistoryFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $intake_id
 * @property IntakeStatus|null $from_status
 * @property IntakeStatus $to_status
 * @property string $changed_by
 * @property string|null $remark
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class IntakeStatusHistory extends Model
{
    /** @use HasFactory<IntakeStatusHistoryFactory> */
    use HasFactory, HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'intake_id',
        'from_status',
        'to_status',
        'changed_by',
        'remark',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => IntakeStatus::class,
            'to_status' => IntakeStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Intake, $this>
     */
    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
