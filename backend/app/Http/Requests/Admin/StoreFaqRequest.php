<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:150'],
            'title_ar' => ['required', 'string', 'max:150'],
            'steps_en' => ['required', 'array', 'min:1'],
            'steps_en.*' => ['string', 'max:1000'],
            'steps_ar' => ['required', 'array', 'min:1'],
            'steps_ar.*' => ['string', 'max:1000'],
            'icon' => ['nullable', 'string', Rule::in(['flame', 'sparkles', 'help'])],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
        ];
    }
}
