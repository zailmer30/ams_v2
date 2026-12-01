<?php

namespace App\Http\Requests;

use App\Models\Barangay;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBarangayRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barangay = $this->route('barangay');

        return $barangay instanceof Barangay
            && ($this->user()?->can('update', $barangay) ?? false);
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
        $barangay = $this->route('barangay');
        $id = $barangay instanceof Barangay ? $barangay->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'psgc_code' => ['nullable', 'string', 'regex:/^\d{10}$/', Rule::unique(Barangay::class, 'psgc_code')->ignore($id)],
        ];
    }
}
