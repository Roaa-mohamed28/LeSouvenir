<?php

namespace Tests\Feature\Repositories;

use App\Repositories\CollectionRepository;
use App\Repositories\Contracts\CollectionRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CollectionRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CollectionRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(CollectionRepositoryInterface::class);
    }

    public function test_find_by_slug(): void
    {
        $this->makeCollection('summer-collection');

        $this->assertSame('summer-collection', $this->repo->findBySlug('summer-collection')?->slug);
        $this->assertNull($this->repo->findBySlug('nope'));
    }

    public function test_list_visible_with_products_only_visible_and_relations_loaded(): void
    {
        $cat = $this->makeCategory('wax-melts');
        $visible = $this->makeCollection('summer', ['display_order' => 1]);
        $hidden = $this->makeCollection('hidden', ['is_visible' => false, 'display_order' => 2]);

        $product = $this->makeProduct($cat, 'jasmine-dreams');
        $visible->products()->attach($product->id);

        $list = $this->repo->listVisibleWithProducts();
        $this->assertCount(1, $list);
        $this->assertSame('summer', $list->first()->slug);
        $this->assertTrue($list->first()->relationLoaded('products'));
        $this->assertCount(1, $list->first()->products);
    }

    public function test_list_admin_includes_hidden(): void
    {
        $this->makeCollection('summer');
        $this->makeCollection('hidden', ['is_visible' => false]);

        $this->assertCount(2, $this->repo->listAdmin());
        $this->assertSame(2, $this->repo->count());
    }
}
