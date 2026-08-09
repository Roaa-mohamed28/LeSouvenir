<?php

namespace App\Services;

use App\Models\Product;
use App\Models\WishlistItem;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;

/**
 * WishlistService — قائمة الأمنيات (كانت wishlist: number[] في localStorage).
 *
 * الأمان:
 * - user_id يأتي من السياق المصادق عليه (auth()->id() لاحقًا) — لا يُقبل من الطلب.
 * - القيد الأساسي (user_id, product_id) في الـDB هو الحارس الأخير ضد التكرار
 *   حتى لو وصل طلبان متزامنان.
 * - كل عمليات "هل يملك؟" مقيّدة بمعرّف المستخدم — لا قائمة أمنيات لأي مستخدم آخر.
 */
class WishlistService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
    ) {
    }

    /** إضافة منتج للأمنيات (idempotent — لا تكرار). تعيد true إذا أُضيف، false إذا كان موجودًا. */
    public function add(int $userId, int $productId): bool
    {
        $this->assertProductExists($productId);

        $exists = WishlistItem::where('user_id', $userId)->where('product_id', $productId)->exists();
        if ($exists) {
            return false;
        }

        try {
            WishlistItem::forceCreate([
                'user_id' => $userId,
                'product_id' => $productId,
            ]);

            return true;
        } catch (QueryException) {
            // سباق: صف أُدرج بين الفحص والإدراج — القيد الأساسي رفضه؛ السلوك idempotent
            return false;
        }
    }

    /** إزالة من الأمنيات. تعيد true إذا أُزيل، false إذا لم تكن موجودة. */
    public function remove(int $userId, int $productId): bool
    {
        $deleted = WishlistItem::where('user_id', $userId)->where('product_id', $productId)->delete();

        return $deleted > 0;
    }

    /** تبديل حالة الأمنيات. تعيد true إذا أصبحت في القائمة. */
    public function toggle(int $userId, int $productId): bool
    {
        if ($this->remove($userId, $productId)) {
            return false;
        }

        return $this->add($userId, $productId);
    }

    public function isWishlisted(int $userId, int $productId): bool
    {
        return WishlistItem::where('user_id', $userId)->where('product_id', $productId)->exists();
    }

    /** منتجات المستخدم في الأمنيات (مع علاقات العرض). */
    public function list(int $userId, array $relations = ['category', 'images', 'collections']): Collection
    {
        return Product::whereIn('id', function ($query) use ($userId) {
            $query->select('product_id')
                ->from('wishlist_items')
                ->where('user_id', $userId);
        })
            ->with($relations)
            ->orderByDesc('created_at')
            ->get();
    }

    private function assertProductExists(int $productId): void
    {
        $product = $this->products->find($productId);
        if (! $product) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException('Product not found.');
        }
    }
}
