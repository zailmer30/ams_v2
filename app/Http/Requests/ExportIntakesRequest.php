<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;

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
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[] = (int) $id;

                continue;
            }

            $ids[] = $id;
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
            'ids.*' => ['integer'],
        ];
    }

    /**
     * @return list<int>
     */
    public function selectedIds(): array
    {
        $ids = $this->validated('ids', []);

        if (! is_array($ids)) {
            return [];
        }

        $clean = [];

        foreach ($ids as $id) {
            if (is_int($id)) {
                $clean[] = $id;
            }
        }

        return array_values(array_unique($clean));
    }
}
