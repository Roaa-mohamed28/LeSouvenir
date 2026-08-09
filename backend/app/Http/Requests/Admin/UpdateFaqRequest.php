<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title_en' => ['sometimes', 'string', 'max:150'],
            'title_ar' => ['sometimes', 'string', 'max:150'],
            'steps_en' => ['sometimes', 'array', 'min:1'],
            'steps_en.*' => ['string', 'max:1000'],
            'steps_ar' => ['sometimes', 'array', 'min:1'],
            'steps_ar.*' => ['string', 'max:1000'],
            'icon' => ['sometimes', 'nullable', 'string', Rule::in(['flame', 'sparkles', 'help'])],
            'display_order' => ['sometimes', 'integer', 'min:0'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }
}
