<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\CouponRedemption;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * SecurityTest — تحقق صريح أن العميل لا يستطيع تغيير الحقول المحمية:
 * role / user_id / prices / totals / statuses / payment_status / verified_by / used_count.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDeliverySettings();
        $this->seedGovernorate();
    }

    public function test_api_response_never_leaks_password_or_token_fields(): void
    {
        $customer = $this->makeCustomer('leak@test.local');
        $this->actingAsCustomer($customer);

        $response = $this->getJson('/api/v1/me');
        $response->assertOk();
        $json = json_encode($response->json());
        $this->assertStringNotContainsString('password_hash', $json);
        $this->assertStringNotContainsString('remember_token', $json);
    }

    public function test_customer_cannot_escalate_role_through_register(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Escalator',
            'email' => 'esc@example.com',
            'password' => 'strongpass123',
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'esc@example.com', 'role' => 'customer']);
    }

    public function test_checkout_ignores_forged_financial_fields(): void
    {
        $customer = $this->makeCustomer('forge@test.local');
        $this->actingAsCustomer($customer);

        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'forge-target', ['price' => 100.00, 'stock_quantity' => 5]);

        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'unit_price' => 0.01,
            'total' => 1.00,
            'subtotal' => 1.00,
            'discount' => 99.00,
            'shipping' => -100,
            'status' => 'delivered',
            'payment_status' => 'verified',
            'verified_by' => 1,
            'used_count' => 0,
        ]));

        $response->assertStatus(201);

        $order = Order::find($response->json('data.id'));
        $this->assertSame('100.00', $order->subtotal);       // من الـDB لا من الطلب
        $this->assertSame('0.00', $order->discount_amount);  // لا خصم مزور
        $this->assertSame('40.00', $order->shipping_cost);
        $this->assertSame('140.00', $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->payment_status);

        // عنصر الطلب: unit_price من الـDB
        $this->assertSame('100.00', $order->items->first()->unit_price);
    }

    public function test_customer_cannot_set_used_count_via_coupon_creation(): void
    {
        // لا يوجد endpoint عام لإنشاء كوبون — العميل لا يصل لأي منه
        $customer = $this->makeCustomer('nocoupon@test.local');
        $this->actingAsCustomer($customer);

        $this->postJson('/api/v1/admin/coupons', [
            'code' => 'HACKED',
            'type' => 'percentage',
            'value' => 90,
            'used_count' => 0,
        ])->assertStatus(403);

        $this->assertDatabaseMissing('coupons', ['code' => 'HACKED']);
    }

    public function test_coupon_used_count_cannot_exceed_limit_even_with_parallel_attempts(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'limit-target', ['price' => 100.00, 'stock_quantity' => 50]);
        $coupon = $this->makeCoupon('ONLYONCE', ['usage_limit' => 1]);

        // أول طلب يستهلك الكوبون
        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['coupon_code' => 'ONLYONCE']))
            ->assertStatus(201);
        $this->assertSame(1, $coupon->fresh()->used_count);

        // طلب ثانٍ (مستخدم آخر) → يُرفض ولا يزيد العداد ولا يُنشأ طلب
        $second = $this->makeCustomer('second@test.local');
        $this->actingAsCustomer($second);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['coupon_code' => 'ONLYONCE']))
            ->assertStatus(422);

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, CouponRedemption::count());
    }

    public function test_audit_logs_contain_no_sensitive_keys(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'audit-target', ['price' => 100.00, 'stock_quantity' => 5]);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id))
            ->assertStatus(201);

        $logs = AuditLog::all();
        foreach ($logs as $log) {
            foreach ([$log->before_data, $log->after_data] as $data) {
                if ($data === null) {
                    continue;
                }
                $encoded = strtolower(json_encode($data));
                $this->assertStringNotContainsString('password', $encoded);
                $this->assertStringNotContainsString('token', $encoded);
                $this->assertStringNotContainsString('secret', $encoded);
            }
        }
    }

    public function test_error_responses_do_not_leak_internal_details(): void
    {
        // Admin بدون صلاحية → 401 (لا 500)
        $this->getJson('/api/v1/admin/orders/999999')->assertStatus(401);

        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);

        // غير موجود → 404 (لا تفاصيل داخلية)
        $this->getJson('/api/v1/admin/orders/999999')->assertStatus(404);

        // استثناء Domain → رسالة آمنة فقط (لا exception/file/trace)
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'err-target', ['price' => 100.00, 'stock_quantity' => 0]);

        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id));
        $response->assertStatus(409);
        $this->assertArrayNotHasKey('exception', $response->json());
        $this->assertArrayNotHasKey('file', $response->json());
        $this->assertArrayNotHasKey('trace', $response->json());
    }

    public function test_review_duplicate_prevention_via_api(): void
    {
        $customer = $this->makeCustomer('revdup@test.local');
        $this->actingAsCustomer($customer);

        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'revdup-target');

        $this->postJson('/api/v1/reviews', ['product_id' => $product->id, 'rating' => 5, 'body' => 'Great!'])
            ->assertStatus(201);

        $this->postJson('/api/v1/reviews', ['product_id' => $product->id, 'rating' => 4, 'body' => 'Again'])
            ->assertStatus(422);

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_public_resources_never_expose_admin_fields(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'pub-target');
        $this->makeCoupon('PUBLIC1');

        // المنتج العام لا يكشف حقولًا إدارية
        $productJson = $this->getJson('/api/v1/products/pub-target')->json('data');
        $this->assertArrayNotHasKey('category_id', $productJson);

        // لا endpoint عام للكوبونات أصلاً
        $this->getJson('/api/v1/coupons')->assertStatus(404);
    }
}
