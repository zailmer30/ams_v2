<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed only the report signatory keys the old AMS printouts already used.
     *
     * Old helper keys with spaces are stored in snake_case:
     * - `governor` ← `governor`
     * - `pswd_officer` ← `pswd officer`
     * - `disbursing_officer` ← `disbursing officer`
     *
     * Values are empty placeholders (never real personal data). Existing rows
     * are left unchanged so a re-seed does not wipe admin-entered names.
     * `vice governor` is not seeded: it only appears in a commented OBR block.
     */
    public function run(): void
    {
        foreach ($this->keys() as $key) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => ''],
            );
        }
    }

    /**
     * @return list<string>
     */
    private function keys(): array
    {
        return [
            'governor',
            'pswd_officer',
            'disbursing_officer',
        ];
    }
}
