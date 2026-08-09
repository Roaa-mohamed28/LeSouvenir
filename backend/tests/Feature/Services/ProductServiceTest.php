<?php

namespace Tests\Feature\Services;

use App\Models\Collection;
use App\Models\Scent;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private ProductService $products;

    protected function setUp(): void
    {
        parent::setUp();
        $this->products = app(ProductService::class);
    }

    public function test_apply_discount_uses_original_price_as_base(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'discounted', ['price' => 100.00]);

        // أول خصم: base = price (لا originalPrice) = 100 → 80
        $this->products->applyDiscount([$product->id], 20);

        $fresh = $product->fresh();
        $this->assertSame('80.00', $fresh->price);
        $this->assertSame('100.00', $fresh->original_price);
        $this->assertSame('20.00', $fresh->discount_percent);

        // خصم ثانٍ: base = originalPrice (100) → 90 (لا تراكم على السعر المخفَّض)
        $this->products->applyDiscount([$product->id], 10);
        $fresh = $product->fresh();
        $this->assertSame('90.00', $fresh->price);
        $this->assertSame('100.00', $fresh->original_price);
        $this->assertSame('10.00', $fresh->discount_percent);

        $this->assertDatabaseHas('audit_logs', ['action' => 'product.price_updated', 'entity_type' => 'product']);
    }

    public function test_remove_discount_restores_original_price(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'restore-me', ['price' => 60.00]);

        $this->products->applyDiscount([$product->id], 25);
        $this->assertSame('45.00', $product->fresh()->price);

        $this->products->removeDiscount([$product->id]);

        $fresh = $product->fresh();
        $this->assertSame('60.00', $fresh->price);
        $this->assertNull($fresh->original_price);
        $this->assertNull($fresh->discount_percent);
    }

    public function test_rounding_matches_half_up(): void
    {
        $category = $this->makeCategory('wax-melts');
        // 99.99 × 10% → 89.991 → round HALF_UP = 89.99
        $product = $this->makeProduct($category, 'round-me', ['price' => 99.99]);

        $this->products->applyDiscount([$product->id], 10);

        $fresh = $product->fresh();
        $this->assertSame('99.99', $fresh->original_price);
        $this->assertSame('89.99', $fresh->price);
    }

    public function test_create_syncs_scents_and_collections(): void
    {
        $category = $this->makeCategory('wax-melts');
        $scent1 = Scent::create(['name' => 'Vanilla', 'slug' => 'vanilla']);
        $scent2 = Scent::create(['name' => 'Amber', 'slug' => 'amber']);
        $collection = Collection::create(['name' => 'Signature', 'slug' => 'signature', 'type' => 'core']);

        $product = $this->products->create([
            'category_id' => $category->id,
            'name' => 'Vanilla Amber Melt',
            'price' => 75.50,
            'stock_quantity' => 10,
        ], [$scent1->id, $scent2->id], [$collection->id]);

        $this->assertSame('vanilla-amber-melt', $product->slug);
        $this->assertCount(2, $product->scents);
        $this->assertCount(1, $product->collections);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.created']);
    }

    public function test_update_syncs_pivots_and_unique_slug(): void
    {
        $category = $this->makeCategory('wax-melts');
        $scent = Scent::create(['name' => 'Rose', 'slug' => 'rose']);
        $product = $this->products->create([
            'category_id' => $category->id,
            'name' => 'First Product',
            'price' => 50.00,
        ]);

        // تحديث مع نطاق جديد
        $this->products->update($product->id, ['name' => 'Second Product'], [$scent->id], null);

        $fresh = $product->fresh(['scents']);
        $this->assertSame('second-product', $fresh->slug);
        $this->assertCount(1, $fresh->scents);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.updated']);
    }

    public function test_slug_uniqueness_is_enforced(): void
    {
        $category = $this->makeCategory('wax-melts');
        $this->products->create(['category_id' => $category->id, 'name' => 'Same Name', 'price' => 10.00]);

        // نفس الاسم → slug فريد تلقائيًا (same-name-2) — لا تصادم مع UNIQUE
        $product = $this->products->create(['category_id' => $category->id, 'name' => 'Same Name', 'price' => 10.00]);

        $this->assertSame('same-name-2', $product->slug);
        $this->assertSame(2, DB::table('products')->count());
    }

    public function test_update_stock_and_set_featured(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'stocked', ['price' => 30.00]);

        $this->assertSame(25, $this->products->updateStock($product->id, 25)->stock_quantity);
        $this->assertTrue($this->products->setFeatured($product->id, true)->is_featured);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.stock_updated']);
    }

    public function test_delete_is_soft(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'soft-delete', ['price' => 30.00]);

        $this->products->delete($product->id);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        // لا يظهر في استعلامات المتجر
        $this->assertNull($this->products->show('soft-delete'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.deleted']);
    }
}
