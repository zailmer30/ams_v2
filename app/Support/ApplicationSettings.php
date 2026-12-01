<?php

namespace App\Support;

/**
 * Signatory keys from the old AMS printouts. Do not invent keys.
 */
final class ApplicationSettings
{
    /**
     * @var array<string, string>
     */
    public const LABELS = [
        'governor' => 'Governor',
        'pswd_officer' => 'PSWD officer',
        'disbursing_officer' => 'Disbursing officer',
    ];

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }
}
