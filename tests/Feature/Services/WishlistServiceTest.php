<?php

namespace Tests\Feature\Services;

use App\Services\WishlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class WishlistServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private WishlistService $wishlist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wishlist = app(WishlistService::class);
    }

    private function setupProduct(): \App\Models\Product
    {
        $category = $this->makeCategory('wax-melts');

        return $this->makeProduct($category, 'wish-me');
    }

    public function test_add_remove_toggle_and_is_wishlisted(): void
    {
        $user = $this->makeUser('wish@test.local');
        $product = $this->setupProduct();

        $this->assertFalse($this->wishlist->isWishlisted($user->id, $product->id));

        $this->assertTrue($this->wishlist->add($user->id, $product->id));
        $this->assertTrue($this->wishlist->isWishlisted($user->id, $product->id));

        // idempotent — إضافة مكررة لا تنشئ صفًا ثانيًا
        $this->assertFalse($this->wishlist->add($user->id, $product->id));
        $this->assertDatabaseCount('wishlist_items', 1);

        $this->assertTrue($this->wishlist->remove($user->id, $product->id));
        $this->assertFalse($this->wishlist->isWishlisted($user->id, $product->id));
        $this->assertFalse($this->wishlist->remove($user->id, $product->id)); // لم تكن موجودة

        // toggle
        $this->assertTrue($this->wishlist->toggle($user->id, $product->id));
        $this->assertFalse($this->wishlist->toggle($user->id, $product->id));
    }

    public function test_ownership_isolation_between_users(): void
    {
        $maya = $this->makeUser('maya@test.local');
        $omar = $this->makeUser('omar@test.local');
        $product = $this->setupProduct();

        $this->wishlist->add($maya->id, $product->id);

        // قائمة عمر لا تحتوي منتج مايا
        $this->assertFalse($this->wishlist->isWishlisted($omar->id, $product->id));
        $this->assertCount(0, $this->wishlist->list($omar->id));
        $this->assertCount(1, $this->wishlist->list($maya->id));

        // إزالة عمر لا تمس قائمة مايا
        $this->assertFalse($this->wishlist->remove($omar->id, $product->id));
        $this->assertTrue($this->wishlist->isWishlisted($maya->id, $product->id));
    }

    public function test_add_missing_product_is_rejected(): void
    {
        $user = $this->makeUser('ghost@test.local');

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->wishlist->add($user->id, 999999);
    }
}
