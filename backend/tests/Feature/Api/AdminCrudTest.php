<?php

namespace Tests\Feature\Api;

use App\Models\Collection;
use App\Models\Scent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsCustomer($this->makeAdmin());
    }

    public function test_admin_product_crud_and_discount(): void
    {
        $category = $this->makeCategory('wax-melts');
        $scent = Scent::create(['name' => 'Vanilla', 'slug' => 'vanilla']);

        // إنشاء
        $create = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'name' => 'Vanilla Melt',
            'price' => 100.00,
            'stock_quantity' => 10,
            'scents' => [$scent->id],
        ]);
        $create->assertStatus(201)->assertJsonPath('data.name', 'Vanilla Melt');
        $productId = $create->json('data.id');

        // خصم — الأسعار تُحسب خادميًا
        $discount = $this->postJson('/api/v1/admin/products/apply-discount', [
            'product_ids' => [$productId],
            'percent' => 20,
        ]);
        $discount->assertOk()->assertJsonPath('updated', 1);

        $show = $this->getJson('/api/v1/admin/products/'.$productId);
        $show->assertOk()
            ->assertJsonPath('data.price', '80.00')
            ->assertJsonPath('data.original_price', '100.00')
            ->assertJsonPath('data.discount_percent', '20.00');

        // تحديث
        $this->putJson('/api/v1/admin/products/'.$productId, ['name' => 'Vanilla Melt Deluxe'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'vanilla-melt-deluxe');

        // تحديث مخزون
        $this->putJson('/api/v1/admin/products/'.$productId.'/stock', ['stock_quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 3);

        // حذف (soft)
        $this->deleteJson('/api/v1/admin/products/'.$productId)->assertOk();
        $this->getJson('/api/v1/admin/products/'.$productId)->assertStatus(404);
    }

    public function test_admin_category_archive_and_delete_rules(): void
    {
        // إنشاء + أرشفة
        $create = $this->postJson('/api/v1/admin/categories', ['name' => 'Candles']);
        $create->assertStatus(201);
        $categoryId = $create->json('data.id');

        $this->postJson('/api/v1/admin/categories/'.$categoryId.'/archive')->assertOk()->assertJsonPath('data.is_archived', true);
        $this->postJson('/api/v1/admin/categories/'.$categoryId.'/restore')->assertOk()->assertJsonPath('data.is_archived', false);

        // فئة بمنتجات لا تُحذف
        $this->makeProduct(\App\Models\Category::find($categoryId), 'inside-cat');
        $this->deleteJson('/api/v1/admin/categories/'.$categoryId)->assertStatus(422);
    }

    public function test_admin_coupon_crud_with_scope(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'scope-prod');

        $create = $this->postJson('/api/v1/admin/coupons', [
            'code' => 'summer25',
            'type' => 'percentage',
            'value' => 25,
            'applies_to' => 'products',
            'product_ids' => [$product->id],
        ]);
        $create->assertStatus(201)->assertJsonPath('data.code', 'SUMMER25');
        $couponId = $create->json('data.id');

        // تفعيل/تعطيل
        $this->putJson('/api/v1/admin/coupons/'.$couponId.'/active', ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // حذف
        $this->deleteJson('/api/v1/admin/coupons/'.$couponId)->assertOk();
        $this->assertDatabaseMissing('coupons', ['id' => $couponId]);
    }

    public function test_admin_collection_crud_and_visibility(): void
    {
        $create = $this->postJson('/api/v1/admin/collections', [
            'name' => 'Signature',
            'type' => 'core',
        ]);
        $create->assertStatus(201);
        $collectionId = $create->json('data.id');

        $this->postJson('/api/v1/admin/collections/'.$collectionId.'/toggle-visibility')
            ->assertOk()
            ->assertJsonPath('data.is_visible', false);

        $this->putJson('/api/v1/admin/collections/'.$collectionId, ['description' => 'Curated'])
            ->assertOk()
            ->assertJsonPath('data.description', 'Curated');

        $this->deleteJson('/api/v1/admin/collections/'.$collectionId)->assertOk();
    }

    public function test_admin_faq_crud_and_move(): void
    {
        $create = $this->postJson('/api/v1/admin/faqs', [
            'title_en' => 'How to Use',
            'title_ar' => 'طريقة الاستخدام',
            'steps_en' => ['Step 1'],
            'steps_ar' => ['خطوة ١'],
            'icon' => 'flame',
        ]);
        $create->assertStatus(201)->assertJsonPath('data.display_order', 1);

        $this->postJson('/api/v1/admin/faqs', [
            'title_en' => 'Delivery',
            'title_ar' => 'التوصيل',
            'steps_en' => ['Step 1'],
            'steps_ar' => ['خطوة ١'],
        ])->assertStatus(201)->assertJsonPath('data.display_order', 2);

        $firstId = $create->json('data.id');
        $this->postJson('/api/v1/admin/faqs/'.$firstId.'/move', ['direction' => 'down'])->assertOk();

        // التحقق من إعادة الترقيم عبر قائمة الأدمن
        $orders = collect($this->getJson('/api/v1/admin/faqs')->json('data'))->pluck('display_order');
        $this->assertSame([1, 2], $orders->all());
    }

    public function test_admin_settings_update_and_governorates(): void
    {
        $this->putJson('/api/v1/admin/settings', ['delivery' => ['defaultShippingCost' => 70]])
            ->assertOk()
            ->assertJsonPath('data.delivery.defaultShippingCost', 70)
            ->assertJsonPath('data.delivery.freeShippingAbove', 500); // دمج لا مسح

        // محافظة جديدة
        $this->postJson('/api/v1/admin/governorates', [
            'name_en' => 'Aswan',
            'name_ar' => 'أسوان',
            'shipping_cost' => 80,
        ])->assertStatus(201);

        $this->getJson('/api/v1/admin/governorates')->assertOk();
    }

    public function test_admin_review_moderation_and_audit_logs_readonly(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'review-target');
        $user = $this->makeCustomer('reviewer@test.local');
        $review = $this->makeReview($product, $user, 5, ['status' => 'pending']);

        // اعتدال
        $this->putJson('/api/v1/admin/reviews/'.$review->id.'/status', ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // سجل التدقيق قابل للقراءة فقط — لا يوجد أي endpoint تعديل/حذف
        $this->getJson('/api/v1/admin/audit-logs')->assertOk();
        $logs = $this->getJson('/api/v1/admin/audit-logs?action=review.status_changed');
        $logs->assertOk();
        $this->assertGreaterThan(0, count($logs->json('data')));
    }

    public function test_admin_order_status_transition_via_api(): void
    {
        $order = $this->makeOrder('LS-7777');
        $order->status = 'pending';
        $order->save();

        $this->putJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('data.status', 'preparing');

        // قفزة غير قانونية → 409
        $this->putJson('/api/v1/admin/orders/'.$order->id.'/status', ['status' => 'delivered'])
            ->assertStatus(409);
    }
}
