<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\Municipality;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use RuntimeException;

class MunicipalitySeeder extends Seeder
{
    /**
     * Seed Davao del Sur municipalities and barangays from the PSA PSGC snapshot.
     *
     * Idempotent: upserts by `psgc_code` (including soft-deleted rows) and does
     * not reset `is_active` or restore deactivated lookups.
     */
    public function run(): void
    {
        $path = database_path('data/psgc/davao-del-sur.json');

        if (! File::exists($path)) {
            throw new RuntimeException("Missing PSGC data file at [{$path}].");
        }

        $decoded = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded) || ! isset($decoded['municipalities']) || ! is_array($decoded['municipalities'])) {
            throw new RuntimeException('PSGC data file is missing a municipalities list.');
        }

        foreach ($decoded['municipalities'] as $row) {
            $this->seedMunicipality($row);
        }
    }

    private function seedMunicipality(mixed $row): void
    {
        if (! is_array($row)) {
            throw new RuntimeException('Invalid municipality row in PSGC data.');
        }

        $name = $row['name'] ?? null;
        $psgc = $row['psgc_code'] ?? null;
        $barangays = $row['barangays'] ?? null;

        if (! is_string($name) || $name === '' || ! is_string($psgc) || $psgc === '') {
            throw new RuntimeException('Municipality is missing name or psgc_code.');
        }

        if (! is_array($barangays)) {
            throw new RuntimeException("Municipality [{$name}] is missing barangays.");
        }

        $municipality = Municipality::withTrashed()->updateOrCreate(
            ['psgc_code' => $psgc],
            ['name' => $name],
        );

        foreach ($barangays as $barangayRow) {
            $this->seedBarangay($municipality, $barangayRow);
        }
    }

    private function seedBarangay(Municipality $municipality, mixed $row): void
    {
        if (! is_array($row)) {
            throw new RuntimeException("Invalid barangay row for municipality [{$municipality->name}].");
        }

        $name = $row['name'] ?? null;
        $psgc = $row['psgc_code'] ?? null;

        if (! is_string($name) || $name === '' || ! is_string($psgc) || $psgc === '') {
            throw new RuntimeException("Barangay is missing name or psgc_code under [{$municipality->name}].");
        }

        Barangay::withTrashed()->updateOrCreate(
            ['psgc_code' => $psgc],
            [
                'name' => $name,
                'municipality_id' => $municipality->id,
            ],
        );
    }
}
