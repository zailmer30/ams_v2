<?php

namespace App\Http\Requests;

use App\Models\Assistance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssistanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assistance = $this->route('assistance');

        return $assistance instanceof Assistance
            && ($this->user()?->can('update', $assistance) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $description = $this->input('description');
        $problem = $this->input('problem_presented');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'description' => is_string($description) && trim($description) !== '' ? trim($description) : null,
            'problem_presented' => is_string($problem) ? trim($problem) : $problem,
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
}
