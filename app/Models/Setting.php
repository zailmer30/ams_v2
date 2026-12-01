<?php

namespace App\Models;

use Database\Factories\SettingFactory;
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
 *
 * Do not invent additional keys.
 *
 * @property int $id
 * @property string $key
 * @property string $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];
}
