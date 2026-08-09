<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * WishlistController — قائمة الأمنيات.
 * user_id يأتي من auth فقط (لا يُقبل من الطلب إطلاقًا) —
 * العزل البنيوي يمنع أي IDOR على أمنيات الآخرين.
 */
class WishlistController extends Controller
{
    public function __construct(private readonly WishlistService $wishlist)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return ProductResource::collection(
            $this->wishlist->list($request->user()->id)
        )->response();
    }

    /** إضافة منتج للأمنيات. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $added = $this->wishlist->add($request->user()->id, (int) $data['product_id']);

        return response()->json(['wishlisted' => true, 'added' => $added], $added ? 201 : 200);
    }

    /** إزالة منتج من الأمنيات. */
    public function destroy(Request $request, int $productId): JsonResponse
    {
        $removed = $this->wishlist->remove($request->user()->id, $productId);

        return response()->json(['wishlisted' => false, 'removed' => $removed]);
    }

    /** تبديل حالة الأمنيات. */
    public function toggle(Request $request, int $productId): JsonResponse
    {
        $wishlisted = $this->wishlist->toggle($request->user()->id, $productId);

        return response()->json(['wishlisted' => $wishlisted]);
    }
}
