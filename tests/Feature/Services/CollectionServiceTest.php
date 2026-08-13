<?php

namespace Tests\Feature\Services;

use App\Models\Collection;
use App\Services\CollectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CollectionServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CollectionService $collections;

    protected function setUp(): void
    {
        parent::setUp();
        $this->collections = app(CollectionService::class);
    }

    public function test_create_with_products_and_visibility(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'sig-1');
        $p2 = $this->makeProduct($category, 'sig-2');

        $collection = $this->collections->create(
            ['name' => 'Signature Collection', 'type' => 'core', 'accent' => '#C9184A'],
            [$p1->id, $p2->id],
        );

        $this->assertSame('signature-collection', $collection->slug);
        $this->assertTrue($collection->is_visible);
        $this->assertCount(2, $collection->products);
        $this->assertDatabaseHas('audit_logs', ['action' => 'collection.created']);
    }

    public function test_update_syncs_products_and_toggles_visibility(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'a-1');
        $p2 = $this->makeProduct($category, 'a-2');
        $collection = $this->collections->create(['name' => 'Gift Boxes', 'type' => 'core'], [$p1->id]);

        $updated = $this->collections->update($collection->id, ['description' => 'Curated'], [$p2->id]);
        $this->assertSame('Curated', $updated->description);
        $this->assertCount(1, $updated->products);
        $this->assertSame($p2->id, $updated->products->first()->id);

        $this->assertFalse($this->collections->toggleVisibility($collection->id, false)->is_visible);
        $this->assertDatabaseHas('audit_logs', ['action' => 'collection.updated']);
    }

    public function test_delete_detaches_products_and_audits(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'd-1');
        $collection = $this->collections->create(['name' => 'Festival', 'type' => 'festival'], [$p1->id]);

        $this->collections->delete($collection->id);

        $this->assertDatabaseMissing('collections', ['id' => $collection->id]);
        $this->assertDatabaseMissing('product_collection', ['collection_id' => $collection->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'collection.deleted']);
    }

    public function test_list_visible_with_products(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'v-1');
        $visible = $this->collections->create(['name' => 'Visible Col', 'type' => 'core'], [$p1->id]);
        $hidden = $this->collections->create(['name' => 'Hidden Col', 'type' => 'core']);
        $this->collections->toggleVisibility($hidden->id, false);

        $list = $this->collections->listVisibleWithProducts();
        $this->assertSame(1, $list->count());
        $this->assertSame($visible->id, $list->first()->id);
        $this->assertCount(1, $list->first()->products);
    }
}
