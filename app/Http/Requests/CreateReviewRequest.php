<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * CreateReviewRequest — إنشاء تقييم.
 * user_id/status لا يُقبلان من العميل — الـService يضبطهما خادميًا.
 */
class CreateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null; // عميل مصادق فقط
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.between' => 'Rating must be between 1 and 5.',
        ];
    }
}
