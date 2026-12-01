<?php

namespace App\Services\Psgc;

use App\Exceptions\PsgcException;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class BarangaySync
{
    public function __construct(
        private PsgcClient $client,
        private AuditLogger $audit,
    ) {}

    public function pull(Municipality $municipality): BarangaySyncResult
    {
        $code = $municipality->psgc_code;

        if ($code === null || $code === '') {
            throw new PsgcException('Add a PSGC code before fetching barangays.');
        }

        $rows = $this->client->barangays($code);

        return DB::transaction(function () use ($municipality, $rows): BarangaySyncResult {
            $created = 0;
            $updated = 0;

            foreach ($rows as $row) {
                $storedCode = PsgcCode::toStored($row['code'] ?? null, $row['psgc10DigitCode'] ?? null);
                $name = $row['name'] ?? null;

                if ($storedCode === null || ! is_string($name) || trim($name) === '') {
                    continue;
                }

                $name = trim($name);
                $existing = Barangay::withTrashed()->where('psgc_code', $storedCode)->first();

                if ($existing === null) {
                    $barangay = new Barangay;
                    $barangay->municipality_id = $municipality->id;
                    $barangay->name = $name;
                    $barangay->psgc_code = $storedCode;
                    $barangay->is_active = true;
                    $barangay->save();

                    $this->audit->log('barangay.created', $barangay, null, [
                        'name' => $barangay->name,
                        'psgc_code' => $barangay->psgc_code,
                        'municipality_id' => $barangay->municipality_id,
                        'is_active' => true,
                    ]);
                    $created++;

                    continue;
                }

                if ($existing->municipality_id !== $municipality->id) {
                    continue;
                }

                if ($existing->name === $name) {
                    continue;
                }

                $before = $existing->name;
                $existing->name = $name;
                $existing->save();

                $this->audit->log('barangay.updated', $existing, [
                    'name' => $before,
                ], [
                    'name' => $existing->name,
                ]);
                $updated++;
            }

            return new BarangaySyncResult($created, $updated);
        });
    }
}
