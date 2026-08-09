<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use App\Models\Product;

/**
 * ProductRepositoryInterface — وصول للبيانات فقط (Data Access).
 * لا Business Logic، لا Authorization، لا HTTP/Validation.
 * كل الاستعلامات Parameterized عبر Eloquent.
 */
interface ProductRepositoryInterface
{
    public function find(int $id): ?Product;

    public function findBySlug(string $slug): ?Product;

    /** تحميل منتج مع علاقات محددة (images, scents, collections, category, reviews...). */
    public function findWithRelations(int $id, array $relations = []): ?Product;

    public function findBySlugWithRelations(string $slug, array $relations = []): ?Product;

    /**
     * قراءة المنتجات بالأسعار/المخزون داخل معاملة الـCheckout مع قفل صفوف
     * (SELECT ... FOR UPDATE — التصميم §3.2). يُستدعى داخل DB::transaction فقط.
     *
     * @param  array<int>  $ids
     */
    public function findByIdsForUpdate(array $ids): Collection;

    /**
     * تصفية المتجر (useFilteredProducts): categorySlug / collectionSlug / search / sort.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateStorefront(array $filters, int $perPage = 12): LengthAwarePaginator;

    public function paginateFeatured(int $perPage = 12): LengthAwarePaginator;

    /**
     * بحث/قائمة أدمن المنتجات (AdminProducts): search (name/category/subtitle) + categoryId.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateAdmin(array $filters, int $perPage = 20): LengthAwarePaginator;

    public function count(): int;

    /**
     * خصم مخزون ذرّي مشروط (compare-and-set — التصميم §4/§5).
     * يعيد true إذا أُثر صف (المخزون كافٍ أو غير متتبَّع)، false إذا غير كافٍ
     * (يُفشل الـCheckout → ROLLBACK). يُستدعى داخل DB::transaction فقط.
     */
    public function decrementStockQuantity(int $productId, int $quantity): bool;
}
