<?php

namespace App\Models;

use Database\Factories\PayeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string|null $title
 * @property string|null $address
 * @property string|null $signatory_name
 * @property string|null $signatory_designation
 * @property string|null $payee_type
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Payee extends Model
{
    /**
     * Payee types offered by the old AMS form.
     *
     * @var list<string>
     */
    public const TYPES = [
        'hospital',
        'burial',
    ];

    /** @use HasFactory<PayeeFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'title',
        'address',
        'signatory_name',
        'signatory_designation',
        'payee_type',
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
