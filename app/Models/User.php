<?php

namespace App\Models;

use App\Authorization\PermissionCatalog;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property CarbonInterface|null $deactivated_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonInterface|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUlids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        $role = config('permissions.super_admin_role');

        return is_string($role) && $role !== '' && $this->hasRole($role);
    }

    public function isLastActiveSuperAdmin(): bool
    {
        if ($this->deactivated_at !== null || ! $this->isSuperAdmin()) {
            return false;
        }

        return self::query()
            ->whereNull('deactivated_at')
            ->whereHas('roles', fn ($query) => $query->where('name', config('permissions.super_admin_role')))
            ->count() <= 1;
    }

    /**
     * Flat "{module}.{action}" grants. Super Admin receives the whole catalog.
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        if ($this->isSuperAdmin()) {
            return PermissionCatalog::names();
        }

        return $this->stringList($this->getAllPermissions()->pluck('name'));
    }

    /**
     * Role names for display. Authorization must not branch on these.
     *
     * @return list<string>
     */
    public function roleNames(): array
    {
        return $this->stringList($this->getRoleNames());
    }

    /**
     * @return HasMany<Intake, $this>
     */
    public function processedIntakes(): HasMany
    {
        return $this->hasMany(Intake::class, 'processed_by');
    }

    /**
     * @return HasMany<Intake, $this>
     */
    public function reviewedIntakes(): HasMany
    {
        return $this->hasMany(Intake::class, 'reviewed_by');
    }

    /**
     * @return HasMany<IntakeStatusHistory, $this>
     */
    public function intakeStatusChanges(): HasMany
    {
        return $this->hasMany(IntakeStatusHistory::class, 'changed_by');
    }

    /**
     * @param  iterable<mixed>  $values
     * @return list<string>
     */
    private function stringList(iterable $values): array
    {
        $names = [];

        foreach ($values as $value) {
            if (is_string($value) && $value !== '') {
                $names[] = $value;
            }
        }

        sort($names);

        return $names;
    }
}
