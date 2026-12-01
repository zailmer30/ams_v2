<?php

namespace App\Http\Requests;

use App\Models\FundSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFundSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $fundSource = $this->route('fund_source');

        return $fundSource instanceof FundSource
            && ($this->user()?->can('update', $fundSource) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        $code = $this->input('code');

        $this->merge([
            'title' => is_string($title) ? trim($title) : $title,
            'code' => is_string($code) ? strtoupper(trim($code)) : $code,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $fundSource = $this->route('fund_source');
        $id = $fundSource instanceof FundSource ? $fundSource->id : null;

        return [
            'title' => ['required', 'string', 'max:255', Rule::unique(FundSource::class, 'title')->ignore($id)],
            'code' => ['required', 'string', 'max:32', 'alpha_dash', Rule::unique(FundSource::class, 'code')->ignore($id)],
        ];
    }
}
