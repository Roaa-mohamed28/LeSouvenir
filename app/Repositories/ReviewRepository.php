<?php

namespace App\Repositories;

use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * ReviewRepository — Data Access فقط.
 */
class ReviewRepository implements ReviewRepositoryInterface
{
    public function find(int $id): ?Review
    {
        return Review::find($id);
    }

    public function findForUserAndProduct(int $userId, int $productId): ?Review
    {
        return Review::where('user_id', $userId)
            ->where('product_id', $productId)
            ->first();
    }

    public function paginateApprovedForProduct(int $productId, int $perPage = 10): LengthAwarePaginator
    {
        return Review::where('product_id', $productId)
            ->where('status', 'approved')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function paginateApproved(int $perPage = 10): LengthAwarePaginator
    {
        return Review::where('status', 'approved')
            ->with('product:id,name')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function ratingSummaryForProducts(array $productIds): Collection
    {
        // تعبير تجميعي ثابت (لا يحتوي أي مدخلات مستخدم) — Aggregate ضروري للـAVG/COUNT
        return Review::whereIn('product_id', $productIds)
            ->where('status', 'approved')
            ->selectRaw('product_id, AVG(rating) as avg_rating, COUNT(*) as review_count')
            ->groupBy('product_id')
            ->get();
    }

    public function paginateAdmin(?string $status, int $perPage = 20): LengthAwarePaginator
    {
        return Review::query()
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
