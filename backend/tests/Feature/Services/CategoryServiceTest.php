<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\DomainException;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CategoryService $categories;

    protected function setUp(): void
    {
        parent::setUp();
        $this->categories = app(CategoryService::class);
    }

    public function test_create_generates_slug(): void
    {
        $category = $this->categories->create(['name' => 'Wax Melts', 'copy' => 'Handmade']);

        $this->assertSame('wax-melts', $category->slug);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.created']);
    }

    public function test_update_and_archive_restore(): void
    {
        $category = $this->categories->create(['name' => 'Candles']);

        $updated = $this->categories->update($category->id, ['name' => 'Scented Candles']);
        $this->assertSame('Scented Candles', $updated->name);
        $this->assertSame('scented-candles', $updated->slug);

        $this->assertTrue($this->categories->archive($category->id)->is_archived);
        $this->assertFalse($this->categories->restore($category->id)->is_archived);
    }

    public function test_delete_category_with_products_is_rejected(): void
    {
        $category = $this->makeCategory('busy');
        $this->makeProduct($category, 'inside');

        $this->expectException(DomainException::class);
        $this->categories->delete($category->id);
    }

    public function test_delete_empty_category_succeeds(): void
    {
        $category = $this->categories->create(['name' => 'Empty']);

        $this->categories->delete($category->id);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.deleted']);
    }

    public function test_list_active_excludes_archived(): void
    {
        $this->categories->create(['name' => 'Visible']);
        $archived = $this->categories->create(['name' => 'Hidden']);
        $this->categories->archive($archived->id);

        $this->assertSame(1, $this->categories->listActiveOrdered()->count());
        $this->assertSame(2, $this->categories->listAdmin()->count());
    }
}
