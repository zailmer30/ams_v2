<?php

namespace App\Services\Payees;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PayeeLogo
{
    public function store(UploadedFile $file): string
    {
        $extension = $this->extension($file);
        $path = $file->storeAs(
            'payee-logos',
            Str::lower((string) Str::ulid()).'.'.$extension,
            'public',
        );

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'logo' => 'The logo could not be saved.',
            ]);
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (! is_string($path) || ! str_starts_with($path, 'payee-logos/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function extension(UploadedFile $file): string
    {
        $extension = strtolower($file->extension());

        if ($extension === 'jpeg') {
            return 'jpg';
        }

        if (in_array($extension, ['jpg', 'png', 'webp'], true)) {
            return $extension;
        }

        throw ValidationException::withMessages([
            'logo' => 'The logo must be a PNG, JPG, or WebP image.',
        ]);
    }
}
