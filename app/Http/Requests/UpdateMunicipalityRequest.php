<?php

namespace App\Http\Requests;

use App\Models\Municipality;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMunicipalityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $municipality = $this->route('municipality');

        return $municipality instanceof Municipality
            && ($this->user()?->can('update', $municipality) ?? false);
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
        $municipality = $this->route('municipality');
        $id = $municipality instanceof Municipality ? $municipality->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'psgc_code' => ['required', 'string', 'regex:/^\d{10}$/', Rule::unique(Municipality::class, 'psgc_code')->ignore($id)],
        ];
    }
}
