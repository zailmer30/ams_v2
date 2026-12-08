<?php

namespace App\Models;

use Database\Factories\PayeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property string $name
 * @property string|null $title
 * @property string|null $address
 * @property string|null $signatory_name
 * @property string|null $signatory_designation
 * @property string|null $payee_type
 * @property string|null $logo_path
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
        'logo_path',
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

    /**
     * Public URL for a logo stored by this application. Other paths are ignored.
     */
    public function logoUrl(): ?string
    {
        $path = $this->logo_path;

        if (! is_string($path) || ! str_starts_with($path, 'payee-logos/')) {
            return null;
        }

        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        // Root-relative so the image loads from whatever host opened the page.
        // An absolute APP_URL (often localhost) fails when the browser used 127.0.0.1.
        return '/storage/'.$path;
    }
}
