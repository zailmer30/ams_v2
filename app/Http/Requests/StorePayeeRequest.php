<?php

namespace App\Http\Requests;

use App\Models\Payee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payee::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalized());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Payee::class, 'name')],
            'title' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'signatory_name' => ['nullable', 'string', 'max:255'],
            'signatory_designation' => ['nullable', 'string', 'max:255'],
            'payee_type' => ['nullable', 'string', Rule::in(Payee::TYPES)],
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalized(): array
    {
        $values = [];

        foreach (['name', 'title', 'address', 'signatory_name', 'signatory_designation', 'payee_type'] as $key) {
            $value = $this->input($key);

            if (! is_string($value)) {
                $values[$key] = $value;

                continue;
            }

            $trimmed = trim($value);
            $values[$key] = $trimmed === '' ? null : $trimmed;
        }

        return $values;
    }
}
