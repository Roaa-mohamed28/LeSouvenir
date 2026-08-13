<?php

namespace Tests\Feature\Api;

use App\Models\Collection;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * اختبارات إضافات ربط الـFrontend:
 *  - تجميعات التقييمات (rating/reviews_count) في قوائم المتجر — المعتمدة فقط.
 *  - endpoint عام للتقييمات المعتمدة (قسم Reviews بالصفحة الرئيسية).
 *  - نطاقات الكوبون (product_ids/collection_ids) للأدمن فقط.
 */
class PublicStorefrontTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    public function test_public_products_include_rating_and_reviews_count_of_approved_only(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'rose-oud-wax-melt', ['price' => 8.99]);
        $userA = $this->makeUser('a@test.local');
        $userB = $this->makeUser('b@test.local');

        $this->makeReview($product, $userA, 5);
        $this->makeReview($product, $userB, 4, ['status' => 'pending']);

        $response = $this->getJson('/api/v1/products?per_page=50');

        $response->assertOk();
        $item = collect($response->json('data'))->firstWhere('slug', 'rose-oud-wax-melt');
        $this->assertNotNull($item);
        // المعتمدة فقط: تقييم واحد (5) وليس الاثنين
        $this->assertEqualsWithDelta(5.0, (float) $item['rating'], 0.01);
        $this->assertSame(1, (int) $item['reviews_count']);
    }

    public function test_public_product_show_includes_rating(): void
    {
        $category = $this->makeCategory('candles');
        $product = $this->makeProduct($category, 'vanilla-noir-candle');
        $user = $this->makeUser('c@test.local');
        $this->makeReview($product, $user, 5);

        $this->getJson("/api/v1/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.reviews_count', 1);
    }

    public function test_public_reviews_endpoint_returns_only_approved_with_product_name(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'mini-wax-melt-box');
        $userA = $this->makeUser('d@test.local');
        $userB = $this->makeUser('e@test.local');
        $this->makeReview($product, $userA, 5);
        $this->makeReview($product, $userB, 3, ['status' => 'pending']);

        $response = $this->getJson('/api/v1/reviews?per_page=50');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Mini wax melt box', $response->json('data.0.product_name'));
        $this->assertArrayNotHasKey('status', $response->json('data.0'));
    }

    public function test_admin_coupon_index_includes_scopes_but_customer_does_not_see_them(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'rose-wax-melt');
        $collection = $this->makeCollection('gift-edit');

        $coupon = $this->makeCoupon('WELCOME10', ['applies_to' => 'products']);
        $coupon->products()->attach($product->id);
        $coupon->collections()->attach($collection->id);

        // الأدمن يرى النطاقات
        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);
        $this->getJson('/api/v1/admin/coupons?per_page=50')
            ->assertOk()
            ->assertJsonPath('data.0.product_ids.0', $product->id)
            ->assertJsonPath('data.0.collection_ids.0', $collection->id)
            ->assertJsonPath('data.0.used_count', 0);

        // العميل لا يرى used_count ولا النطاقات
        $customer = $this->makeCustomer();
        $this->actingAsCustomer($customer);
        $this->getJson('/api/v1/coupons?per_page=50')->assertStatus(404); // لا يوجد endpoint عام
        $this->getJson('/api/v1/admin/coupons?per_page=50')->assertStatus(403);
    }

    public function test_public_products_reject_unknown_sort_filter(): void
    {
        // per_page يُحول عددًا (ليس قاعدة validation) — الفلاتر المعروفة فقط تُقبل
        $this->getJson('/api/v1/products?sort=price_asc')->assertOk();
        $this->getJson('/api/v1/products?sort=evil')->assertStatus(422);
    }
}
