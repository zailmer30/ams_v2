<?php

namespace App\Http\Requests;

use App\Models\Municipality;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMunicipalityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Municipality::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $code = $this->input('psgc_code');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'psgc_code' => is_string($code) ? trim($code) : $code,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'psgc_code' => ['required', 'string', 'regex:/^\d{10}$/', Rule::unique(Municipality::class, 'psgc_code')],
        ];
    }
}
