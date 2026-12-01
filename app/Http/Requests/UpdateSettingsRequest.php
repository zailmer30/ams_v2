<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Setting::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $settings = $this->input('settings');

        if (! is_array($settings)) {
            return;
        }

        $normalized = [];

        foreach ($settings as $key => $value) {
            if (! is_string($key)) {
                $normalized[$key] = $value;

                continue;
            }

            $normalized[$key] = is_string($value) ? trim($value) : '';
        }

        $this->merge(['settings' => $normalized]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $settings = $this->input('settings');

            if (! is_array($settings)) {
                return;
            }

            if (array_is_list($settings)) {
                $validator->errors()->add('settings', 'Settings must be keyed by name.');

                return;
            }

            /** @var list<string> $existing */
            $existing = Setting::query()->pluck('key')->all();

            foreach ($settings as $key => $value) {
                if (! is_string($key) || ! in_array($key, $existing, true)) {
                    $validator->errors()->add('settings.'.$key, 'This setting does not exist.');
                }
            }
        });
    }
}
