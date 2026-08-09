<?php

namespace Tests\Feature\Repositories;

use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\CategoryRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CategoryRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CategoryRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(CategoryRepositoryInterface::class);
    }

    public function test_find_by_slug(): void
    {
        $this->makeCategory('wax-melts');

        $this->assertSame('wax-melts', $this->repo->findBySlug('wax-melts')?->slug);
        $this->assertNull($this->repo->findBySlug('nope'));
    }

    public function test_list_active_excludes_archived_and_orders_by_display_order(): void
    {
        $this->makeCategory('wax-melts', ['display_order' => 2]);
        $this->makeCategory('candles', ['display_order' => 1]);
        $this->makeCategory('burners', ['display_order' => 3, 'is_archived' => true]);

        $active = $this->repo->listActiveOrdered();
        $this->assertCount(2, $active);
        $this->assertSame('candles', $active[0]->slug);
        $this->assertSame('wax-melts', $active[1]->slug);
    }

    public function test_list_admin_includes_archived(): void
    {
        $this->makeCategory('wax-melts');
        $this->makeCategory('burners', ['is_archived' => true]);

        $this->assertCount(2, $this->repo->listAdmin());
        $this->assertSame(2, $this->repo->count());
    }
}
