<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Services\ProductService;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ProductController — متجر عام (Public).
 * عرض فقط — لا إنشاء/تعديل هنا (AdminProductController).
 */
class ProductController extends Controller
{
    public function __construct(private readonly ProductService $products)
    {
    }

    /** قائمة المتجر: filters = category/collection/search/sort — كلها اختيارية. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'collection' => ['nullable', 'string', 'max:180'],
            'search' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'string', 'in:price_asc,price_desc,newest'],
        ]);

        $paginator = $this->products->paginateStorefront([
            'categorySlug' => $filters['category'] ?? null,
            'collectionSlug' => $filters['collection'] ?? null,
            'search' => $filters['search'] ?? null,
            'sort' => $filters['sort'] ?? null,
        ], $this->perPage($request, 12));

        return ProductResource::collection($paginator)->response();
    }

    /** صفحة المنتج بالـslug (مع العلاقات). */
    public function show(string $slug): JsonResponse
    {
        $product = $this->products->show($slug);

        abort_unless($product, 404, 'Product not found.');

        return (new ProductResource($product))->response();
    }

    /** المنتجات المميزة. */
    public function featured(Request $request): JsonResponse
    {
        return ProductResource::collection(
            $this->products->paginateFeatured($this->perPage($request, 12))
        )->response();
    }

    /** تقييمات المنتج المعتمدة فقط (صفحة المنتج). */
    public function reviews(Request $request, string $slug, ReviewService $reviews): JsonResponse
    {
        $product = $this->products->show($slug, []);
        abort_unless($product, 404, 'Product not found.');

        return ReviewResource::collection(
            $reviews->paginateApprovedForProduct($product->id, $this->perPage($request, 10))
        )->response();
    }
}
