<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const KEYS = ['budget_officer', 'accountant', 'treasurer'];

    public function up(): void
    {
        $existing = DB::table('settings')->whereIn('key', self::KEYS)->pluck('key')->all();
        $now = now();

        foreach (self::KEYS as $key) {
            if (in_array($key, $existing, true)) {
                continue;
            }

            DB::table('settings')->insert([
                'id' => strtolower((string) Str::ulid()),
                'key' => $key,
                'value' => '',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::KEYS)->delete();
    }
};
