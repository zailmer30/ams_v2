<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class ExportIntakesRequest extends IndexIntakesRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('intakes.export');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (! $this->query->has('ids') && ! $this->exists('ids')) {
            return;
        }

        $raw = $this->query('ids', $this->input('ids'));

        if (is_string($raw)) {
            $raw = $raw === '' ? [] : explode(',', $raw);
        }

        if (! is_array($raw)) {
            $this->merge(['ids' => $raw]);

            return;
        }

        $ids = [];

        foreach ($raw as $id) {
            if (is_string($id) && Str::isUlid($id)) {
                $ids[] = strtolower($id);
            }
        }

        $this->merge(['ids' => array_values(array_unique($ids, SORT_REGULAR))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'ids' => ['nullable', 'array', 'max:500'],
            'ids.*' => ['string', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i'],
        ];
    }

    /**
     * @return list<string>
     */
    public function selectedIds(): array
    {
        $ids = $this->validated('ids', []);

        if (! is_array($ids)) {
            return [];
        }

        $clean = [];

        foreach ($ids as $id) {
            if (is_string($id) && Str::isUlid($id)) {
                $clean[] = strtolower($id);
            }
        }

        return array_values(array_unique($clean));
    }
}
