<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

/**
 * Stores a calendar date as an encrypted Y-m-d string.
 *
 * Encrypted values cannot be filtered in SQL, which is accepted for birthdates.
 *
 * @implements CastsAttributes<CarbonImmutable|null, DateTimeInterface|string|null>
 */
final class EncryptedDate implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse(Crypt::decryptString((string) $value))->startOfDay();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            $date = CarbonImmutable::parse($value->format('Y-m-d'))->toDateString();
        } elseif (is_string($value)) {
            $date = CarbonImmutable::parse($value)->toDateString();
        } else {
            throw new InvalidArgumentException("Attribute [{$key}] must be a date string or DateTimeInterface.");
        }

        return Crypt::encryptString($date);
    }
}
