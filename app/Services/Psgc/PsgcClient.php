<?php

namespace App\Services\Psgc;

use App\Exceptions\PsgcException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PsgcClient
{
    /**
     * Barangays for a city or municipality. Municipalities are tried first;
     * a 404 falls through to the cities endpoint (Digos is a city).
     *
     * @return list<array<string, mixed>>
     */
    public function barangays(string $storedCode): array
    {
        $code = PsgcCode::toApi($storedCode);
        $fromMunicipality = $this->get("municipalities/{$code}/barangays/");

        if ($fromMunicipality !== null) {
            return $fromMunicipality;
        }

        $fromCity = $this->get("cities/{$code}/barangays/");

        if ($fromCity !== null) {
            return $fromCity;
        }

        throw new PsgcException("PSGC has no barangays for {$storedCode}.");
    }

    /**
     * @return list<array<string, mixed>>|null Null when the path is 404.
     */
    private function get(string $path): ?array
    {
        $base = rtrim((string) config('services.psgc.base_url', 'https://psgc.gitlab.io/api'), '/');
        $timeout = (int) config('services.psgc.timeout', 20);

        try {
            $response = Http::baseUrl($base)
                ->acceptJson()
                ->timeout($timeout > 0 ? $timeout : 20)
                ->get($path);
        } catch (ConnectionException) {
            throw new PsgcException('PSGC could not be reached. Try again.');
        }

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw new PsgcException('PSGC could not be reached. Try again.');
        }

        $decoded = $response->json();

        if (! is_array($decoded) || ! array_is_list($decoded)) {
            throw new PsgcException('PSGC returned an unexpected response.');
        }

        $rows = [];

        foreach ($decoded as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
