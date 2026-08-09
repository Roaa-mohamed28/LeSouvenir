<?php

namespace Tests\Feature\Repositories;

use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\ProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class ProductRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private ProductRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(ProductRepositoryInterface::class);
    }

    public function test_find_and_find_by_slug(): void
    {
        $cat = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($cat, 'rose-oud');

        $this->assertSame($product->id, $this->repo->find($product->id)?->id);
        $this->assertSame($product->id, $this->repo->findBySlug('rose-oud')?->id);
        $this->assertNull($this->repo->find(999999));
        $this->assertNull($this->repo->findBySlug('does-not-exist'));
    }

    public function test_find_with_relations(): void
    {
        $cat = $this->makeCategory('candles');
        $product = $this->makeProduct($cat, 'vanilla-noir');

        $loaded = $this->repo->findWithRelations($product->id, ['category', 'images']);
        $this->assertTrue($loaded->relationLoaded('category'));
        $this->assertTrue($loaded->relationLoaded('images'));
    }

    public function test_paginate_storefront_filters_and_sort(): void
    {
        $wax = $this->makeCategory('wax-melts');
        $candles = $this->makeCategory('candles');
        $this->makeProduct($wax, 'rose-oud', ['price' => 30.00]);
        $this->makeProduct($wax, 'lavender', ['price' => 10.00]);
        $this->makeProduct($candles, 'amber-candle', ['price' => 20.00]);

        // تصفية بالفئة
        $byCategory = $this->repo->paginateStorefront(['categorySlug' => 'wax-melts']);
        $this->assertSame(2, $byCategory->total());

        // فرز بالسعر تصاعدي
        $sorted = $this->repo->paginateStorefront(['categorySlug' => 'wax-melts', 'sort' => 'price_asc']);
        $this->assertSame('lavender', $sorted->items()[0]->slug);

        // بحث نصي (Parameterized LIKE)
        $searched = $this->repo->paginateStorefront(['search' => 'amber']);
        $this->assertSame(1, $searched->total());
        $this->assertSame('amber-candle', $searched->items()[0]->slug);
    }

    public function test_paginate_featured(): void
    {
        $cat = $this->makeCategory('gift-sets');
        $this->makeProduct($cat, 'featured-one', ['is_featured' => true]);
        $this->makeProduct($cat, 'featured-two', ['is_featured' => true]);
        $this->makeProduct($cat, 'not-featured');

        $featured = $this->repo->paginateFeatured();
        $this->assertSame(2, $featured->total());
    }

    public function test_paginate_admin_search(): void
    {
        $wax = $this->makeCategory('wax-melts');
        $this->makeProduct($wax, 'rose-oud');
        $this->makeProduct($wax, 'lavender-mist');

        $byName = $this->repo->paginateAdmin(['search' => 'lavender']);
        $this->assertSame(1, $byName->total());

        $byCategory = $this->repo->paginateAdmin(['search' => 'wax', 'categoryId' => $wax->id]);
        $this->assertSame(2, $byCategory->total());
    }

    public function test_find_by_ids_for_update_returns_only_existing(): void
    {
        $cat = $this->makeCategory('tealights');
        $p1 = $this->makeProduct($cat, 'soy-tealights');
        $p2 = $this->makeProduct($cat, 'cedar-tealights');

        $rows = $this->repo->findByIdsForUpdate([$p1->id, $p2->id, 999999]);
        $this->assertCount(2, $rows);
    }

    public function test_count(): void
    {
        $cat = $this->makeCategory('wax-melts');
        $this->makeProduct($cat, 'one');
        $this->makeProduct($cat, 'two');

        $this->assertSame(2, $this->repo->count());
    }
}
