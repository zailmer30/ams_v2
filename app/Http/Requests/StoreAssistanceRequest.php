<?php

namespace App\Http\Requests;

use App\Models\Assistance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssistanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Assistance::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->trimmed('name'),
            'description' => $this->emptyToNull('description'),
            'problem_presented' => $this->trimmed('problem_presented'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', Rule::in(Assistance::DESCRIPTIONS)],
            'problem_presented' => ['required', 'string', 'max:5000'],
        ];
    }

    private function trimmed(string $key): mixed
    {
        $value = $this->input($key);

        return is_string($value) ? trim($value) : $value;
    }

    private function emptyToNull(string $key): mixed
    {
        $value = $this->trimmed($key);

        return $value === '' ? null : $value;
    }
}
