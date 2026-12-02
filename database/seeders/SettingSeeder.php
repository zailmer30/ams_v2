<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\ApplicationSettings;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the report signatory keys in ApplicationSettings::LABELS.
     *
     * Old helper keys with spaces are stored in snake_case:
     * - `governor` ← `governor`
     * - `pswd_officer` ← `pswd officer`
     * - `disbursing_officer` ← `disbursing officer`
     * `budget_officer`, `accountant`, and `treasurer` replace names the old
     * OBR and disbursement voucher hardcoded.
     *
     * Values are empty placeholders (never real personal data). Existing rows
     * are left unchanged so a re-seed does not wipe admin-entered names.
     * `vice governor` is not seeded: it only appears in a commented OBR block.
     */
    public function run(): void
    {
        foreach (array_keys(ApplicationSettings::LABELS) as $key) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => ''],
            );
        }
    }
}
