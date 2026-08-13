<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use App\Models\Review;

/**
 * ReviewRepositoryInterface — وصول للبيانات فقط.
 */
interface ReviewRepositoryInterface
{
    public function find(int $id): ?Review;

    /** تقييم مستخدم لمنتج (فحص UNIQUE قبل الإدراج — القيد الفريد يبقى الحارس الأخير). */
    public function findForUserAndProduct(int $userId, int $productId): ?Review;

    /** تقييمات المنتج المعتمدة فقط (صفحة المنتج: product_id + status=approved). */
    public function paginateApprovedForProduct(int $productId, int $perPage = 10): LengthAwarePaginator;

    /** كل التقييمات المعتمدة مع منتجاتها (ReviewsSection بالمتجر — homepage). */
    public function paginateApproved(int $perPage = 10): LengthAwarePaginator;

    /**
     * ملخص التقييمات (AVG + COUNT) لكل منتج للحالات المعتمدة — يدعم بطاقات الكتالوج
     * (التصميم §8.2 D4: استعلام AVG على فهرس (product_id, status)).
     *
     * @param  array<int>  $productIds
     */
    public function ratingSummaryForProducts(array $productIds): Collection;

    /** قائمة مراجعات الأدمن (AdminReviews) مع تصفية بالحالة. */
    public function paginateAdmin(?string $status, int $perPage = 20): LengthAwarePaginator;
}
