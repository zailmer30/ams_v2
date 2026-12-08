<?php

namespace App\Support;

/**
 * Report signatory keys. The first three come from the old AMS printouts;
 * the budget officer, accountant, and treasurer were hardcoded names on the
 * old OBR and disbursement voucher and are settings by the owner's call.
 * Do not invent other keys.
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
        'budget_officer' => 'Budget officer',
        'accountant' => 'Accountant',
        'treasurer' => 'Treasurer',
    ];

    /**
     * Designation printed under each signatory's name.
     *
     * @var array<string, string>
     */
    public const TITLES = [
        'governor' => 'Provincial Governor',
        'pswd_officer' => 'Provincial Social Welfare and Development Officer',
        'disbursing_officer' => 'Disbursing Officer',
        'budget_officer' => 'Provincial Budget Officer',
        'accountant' => 'Provincial Accountant',
        'treasurer' => 'Provincial Treasurer',
    ];

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function title(string $key): string
    {
        return self::TITLES[$key] ?? self::label($key);
    }
}
