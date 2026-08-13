<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ApplyDiscountRequest — تطبيق/إزالة خصم على منتجات مختارة.
 * الأسعار الناتجة تُحسب خادميًا في ProductService — لا تُقبل من العميل.
 */
class ApplyDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'percent' => ['required', 'numeric', 'between:0,100'],
        ];
    }
}
