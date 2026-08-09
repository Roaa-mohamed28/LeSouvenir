<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UploadProductImageRequest — رفع صورة منتج (أدمن).
 * أمان الملفات (متطلب #16): MIME حقيقي + حجم + امتداد + تخزين باسم عشوائي آمن.
 * التخزين: disk public (تحت products/) — صور المنتجات يجب أن تكون قابلة للعرض
 * عامًا في المتجر (خلافًا لإثباتات الدفع التي تبقى في disk خاص).
 */
class UploadProductImageRequest extends FormRequest
{
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const MAX_BYTES = 4 * 1024 * 1024; // 4MB

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'image' => [
                'required',
                'file',
                'image',
                'max:4096',
                function ($attribute, $value, $fail) {
                    if (! $value instanceof \Illuminate\Http\UploadedFile) {
                        return;
                    }
                    if (! in_array($value->getMimeType(), self::ALLOWED_MIMES, true)) {
                        $fail('Only JPG, PNG or WEBP images are accepted.');
                    }
                    if (! in_array(strtolower($value->getClientOriginalExtension()), self::ALLOWED_EXTENSIONS, true)) {
                        $fail('Invalid image extension.');
                    }
                    if ($value->getSize() > self::MAX_BYTES) {
                        $fail('The image must not exceed 4 MB.');
                    }
                },
            ],
        ];
    }
}
