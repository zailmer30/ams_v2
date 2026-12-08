<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class BulkIntakeIdsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        if ($this->routeIs('intakes.bulk-approve')) {
            return $user->can('intakes.approve');
        }

        if ($this->routeIs('intakes.bulk-destroy')) {
            return $user->can('intakes.delete');
        }

        if ($this->routeIs('intakes.reports.print-many')) {
            return $user->can('reports.print');
        }

        return false;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('ids', []);

        if (! is_array($raw)) {
            return;
        }

        $ids = [];

        foreach ($raw as $id) {
            if (is_string($id) && Str::isUlid($id)) {
                $ids[] = strtolower($id);
            }
        }

        $this->merge([
            'ids' => array_values(array_unique($ids)),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['string', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i'],
        ];
    }

    /**
     * @return list<string>
     */
    public function ids(): array
    {
        $ids = $this->validated('ids');
        $clean = [];

        if (! is_array($ids)) {
            return [];
        }

        foreach ($ids as $id) {
            if (is_string($id) && Str::isUlid($id)) {
                $clean[] = strtolower($id);
            }
        }

        return $clean;
    }
}
