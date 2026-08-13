<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * UploadProofRequest — رفع سكرين شوت إثبات الدفع (InstaPay/Vodafone).
 *
 * أمان الملفات (متطلب #16):
 * - MIME حقيقي عبر getMimeType (وليس الامتداد فقط)
 * - حجم ≤ 2MB
 * - امتدادات الصور المسموحة فقط
 * يُخزَّن في Storage خاص (local — غير public) ولا يُكشف المسار إلا للمخوَّلين.
 */
class UploadProofRequest extends FormRequest
{
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const MAX_BYTES = 2 * 1024 * 1024; // 2MB — مطابق لحد الواجهة الحالية

    public function authorize(): bool
    {
        return true; // ضيوف وعملاء (قبل إتمام الطلب) — مع Rate Limiting على المسار
    }

    public function rules(): array
    {
        return [
            'proof' => [
                'required',
                'file',
                'image',
                'max:2048', // كيلوبايت
                function ($attribute, $value, $fail) {
                    if (! $value instanceof \Illuminate\Http\UploadedFile) {
                        return;
                    }
                    $mime = $value->getMimeType();
                    if (! in_array($mime, self::ALLOWED_MIMES, true)) {
                        $fail('Only JPG, PNG or WEBP images are accepted.');
                    }
                    if (! in_array(strtolower($value->getClientOriginalExtension()), self::ALLOWED_EXTENSIONS, true)) {
                        $fail('Invalid image extension.');
                    }
                    if ($value->getSize() > self::MAX_BYTES) {
                        $fail('The image must not exceed 2 MB.');
                    }
                },
            ],
        ];
    }
}
