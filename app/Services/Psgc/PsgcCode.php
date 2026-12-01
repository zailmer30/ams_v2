<?php

namespace App\Services\Psgc;

/**
 * The PSGC API (psgc.gitlab.io) addresses places with a 9-digit code.
 * Stored codes are the 10-digit `psgc10DigitCode` (a 0 inserted after the region).
 */
final class PsgcCode
{
    public static function toApi(string $stored): string
    {
        if (preg_match('/^\d{10}$/', $stored) === 1 && $stored[2] === '0') {
            return substr($stored, 0, 2).substr($stored, 3);
        }

        return $stored;
    }

    public static function toStored(mixed $code, mixed $tenDigit): ?string
    {
        if (is_string($tenDigit) && preg_match('/^\d{10}$/', $tenDigit) === 1) {
            return $tenDigit;
        }

        if (! is_string($code) || preg_match('/^\d{9,10}$/', $code) !== 1) {
            return null;
        }

        if (strlen($code) === 10) {
            return $code;
        }

        return substr($code, 0, 2).'0'.substr($code, 2);
    }
}
