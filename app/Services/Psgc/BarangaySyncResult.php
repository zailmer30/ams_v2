<?php

namespace App\Services\Psgc;

final class BarangaySyncResult
{
    public function __construct(
        public readonly int $created,
        public readonly int $updated,
    ) {}

    public function message(): string
    {
        return "Fetched barangays from PSGC. {$this->created} added, {$this->updated} updated.";
    }
}
