<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadProductImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * AdminUploadController — رفع ملفات الأدمن (صور المنتجات حاليًا).
 *
 * الأمان:
 * - Admin فقط (middleware admin على المجموعة + authorize في الـRequest).
 * - Laravel يولّد اسمًا عشوائيًا آمنًا (لا اسم ملف العميل، لا path traversal).
 * - MIME/حجم/امتداد مُتحقق منها في UploadProductImageRequest.
 * - Rate limiting عبر throttle:uploads على المسار.
 */
class AdminUploadController extends Controller
{
    /**
     * صورة منتج — disk public (قابلة للعرض في المتجر) تحت products/.
     * الـFrontend يبني الـURL الكامل: {APP_ORIGIN}/storage/{path}.
     */
    public function productImage(UploadProductImageRequest $request): JsonResponse
    {
        $path = $request->file('image')->store('products', 'public');

        return response()->json(['path' => $path], 201);
    }
}
