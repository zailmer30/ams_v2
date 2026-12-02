<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Admin-managed report signatory values.
 *
 * Keys match the old AMS report helpers, with spaces normalized to underscores:
 * - `governor` (old: `governor`)
 * - `pswd_officer` (old: `pswd officer`)
 * - `disbursing_officer` (old: `disbursing officer`)
 * - `budget_officer`, `accountant`, `treasurer` (hardcoded on the old OBR and DV)
 *
 * The list lives in ApplicationSettings. Do not invent additional keys.
 *
 * @property string $id
 * @property string $key
 * @property string $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory, HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];
}
