<?php

namespace App\Services;

use App\Exceptions\Domain\DomainException;
use App\Models\Product;
use App\Models\Review;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * ReviewService — تقييمات العملاء.
 *
 * Business Rules:
 * - التقييم يُنشأ بحالة pending دائمًا (الاعتدال — مطابق addReview في الكود).
 * - author_name Snapshot يُملأ من الاسم وقت الكتابة (لا يُقرأ من الطلب لاحقًا).
 * - تقييم واحد لكل مستخدم لكل منتج: فحص مسبق + UNIQUE(user_id, product_id) في الـDB
 *   (القيد الفريد هو الحارس الأخير ضد السباق).
 * - الحالات المسموحة: pending/approved/hidden فقط.
 *
 * الأمان:
 * - user_id/product_id/status خارج $fillable — تُضبط من كود النظام (المصادق عليه + المنتج).
 * - rating مقيد 1..5 (فحص خادمي + CHECK في الـDB).
 */
class ReviewService
{
    private const VALID_STATUSES = ['pending', 'approved', 'hidden'];

    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
        private readonly ProductRepositoryInterface $products,
        private readonly AuditLogService $audit,
    ) {
    }

    /**
     * إضافة تقييم — userId يأتي من السياق المصادق عليه (auth()->id() لاحقًا).
     */
    public function create(int $userId, int $productId, string $authorName, int $rating, string $body): Review
    {
        if ($rating < 1 || $rating > 5) {
            throw new DomainException('Rating must be between 1 and 5.');
        }
        if (trim($body) === '') {
            throw new DomainException('Review body is required.');
        }

        $product = $this->products->find($productId);
        if (! $product) {
            throw (new ModelNotFoundException())->setModel(Product::class, $productId);
        }

        if ($this->reviews->findForUserAndProduct($userId, $productId) !== null) {
            throw new DomainException('You have already reviewed this product.');
        }

        return DB::transaction(function () use ($userId, $productId, $authorName, $rating, $body) {
            $review = new Review();
            $review->fill([
                'author_name' => mb_substr(trim($authorName), 0, 150),
                'rating' => $rating,
                'body' => trim($body),
            ]);
            // user_id/product_id/status خارج $fillable — إسناد مباشر (الموقع المقصود)
            $review->forceFill([
                'user_id' => $userId,
                'product_id' => $productId,
                'status' => 'pending',
            ]);
            $review->save();

            $this->audit->record('review.created', 'review', $review->id, null, ['product_id' => $productId, 'rating' => $rating], $userId, 'customer');

            return $review->fresh();
        });
    }

    /** تغيير حالة اعتدال تقييم (أدمن). */
    public function moderate(int $reviewId, string $status, ?int $actorId = null): Review
    {
        if (! in_array($status, self::VALID_STATUSES, true)) {
            throw new DomainException('Invalid review status.');
        }

        return DB::transaction(function () use ($reviewId, $status, $actorId) {
            $review = $this->find($reviewId);
            $before = ['status' => $review->status];

            $review->forceFill(['status' => $status])->save();

            $this->audit->record('review.status_changed', 'review', $review->id, $before, ['status' => $status], $actorId, 'admin');

            return $review->fresh();
        });
    }

    public function delete(int $reviewId, ?int $actorId = null): void
    {
        DB::transaction(function () use ($reviewId, $actorId) {
            $review = $this->find($reviewId);

            $this->audit->record('review.deleted', 'review', $review->id, ['status' => $review->status], null, $actorId, 'admin');

            $review->delete();
        });
    }

    public function find(int $reviewId): Review
    {
        $review = $this->reviews->find($reviewId);
        if (! $review) {
            throw (new ModelNotFoundException())->setModel(Review::class, $reviewId);
        }

        return $review;
    }

    public function paginateApprovedForProduct(int $productId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->reviews->paginateApprovedForProduct($productId, $perPage);
    }

    /** كل التقييمات المعتمدة (قسم Reviews في الصفحة الرئيسية). */
    public function paginateApproved(int $perPage = 10): LengthAwarePaginator
    {
        return $this->reviews->paginateApproved($perPage);
    }

    public function ratingSummary(array $productIds)
    {
        return $this->reviews->ratingSummaryForProducts($productIds);
    }

    public function paginateAdmin(?string $status, int $perPage = 20): LengthAwarePaginator
    {
        return $this->reviews->paginateAdmin($status, $perPage);
    }
}
