<?php

namespace App\Http\Requests;

use App\Models\Barangay;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarangayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Barangay::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $code = $this->input('psgc_code');
        $trimmedCode = is_string($code) ? trim($code) : $code;

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'psgc_code' => $trimmedCode === '' ? null : $trimmedCode,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'psgc_code' => ['nullable', 'string', 'regex:/^\d{10}$/', Rule::unique(Barangay::class, 'psgc_code')],
        ];
    }
}
