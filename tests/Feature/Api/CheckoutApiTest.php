<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CheckoutApiTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDeliverySettings();
        $this->seedGovernorate();
    }

    private function makeSellableProduct(float $price = 100.0, int $stock = 5): Product
    {
        $category = $this->makeCategory('cat-'.uniqid());

        return $this->makeProduct($category, 'melt-'.uniqid(), ['price' => $price, 'stock_quantity' => $stock]);
    }

    public function test_guest_checkout_success_with_server_computed_totals(): void
    {
        $product = $this->makeSellableProduct();

        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id));

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.subtotal', '100.00')
            ->assertJsonPath('data.shipping_cost', '40.00')
            ->assertJsonPath('data.total', '140.00');

        // user_id فارغ للضيف
        $this->assertDatabaseHas('orders', ['order_number' => $response->json('data.order_number'), 'user_id' => null]);
        // المخزون نُقص
        $this->assertSame(4, $product->fresh()->stock_quantity);
        // تدقيق
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.created', 'entity_type' => 'order']);
    }

    public function test_authenticated_checkout_sets_user_id_from_auth_not_body(): void
    {
        $customer = $this->makeCustomer('buyer@test.local');
        $this->actingAsCustomer($customer);
        $product = $this->makeSellableProduct();

        // يحاول تمرير user_id غريب + totals — يجب تجاهلها كلها
        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'user_id' => 999,
            'total' => 0.01,
            'subtotal' => 0.01,
            'status' => 'delivered',
            'payment_status' => 'verified',
        ]));

        $response->assertStatus(201);
        $orderId = $response->json('data.id');

        // user_id من السياق (المصادق عليه) وليس من body
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'user_id' => $customer->id]);
        $order = Order::find($orderId);
        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('140.00', $order->total); // لا أثر للـtotal المزور
    }

    public function test_checkout_with_real_bearer_token_links_order_to_customer_without_auth_middleware(): void
    {
        $customer = $this->makeCustomer('bearer-buyer@test.local');
        $token = $customer->createToken('api')->plainTextToken;
        $product = $this->makeSellableProduct();

        // لا actingAs — فقط bearer token حقيقي في الـHeader (سيناريو الإنتاج الفعلي:
        // مسار checkout بلا auth:sanctum عمدًا، والعميل مسجّل دخوله).
        $response = $this->withToken($token)->postJson('/api/v1/checkout', $this->checkoutPayload($product->id));

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'order_number' => $response->json('data.order_number'),
            'user_id' => $customer->id,
        ]);
    }

    public function test_checkout_with_invalid_bearer_token_falls_back_to_guest(): void
    {
        $product = $this->makeSellableProduct();

        // token مزيّف (صيغة صحيحة لكن غير موجود في DB) — يجب أن يمر كضيف بدون خطأ
        $response = $this->withToken('1|'.str_repeat('a', 40))
            ->postJson('/api/v1/checkout', $this->checkoutPayload($product->id));

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', [
            'order_number' => $response->json('data.order_number'),
            'user_id' => null,
        ]);
    }

    public function test_coupon_applied_and_redemption_recorded(): void
    {
        $product = $this->makeSellableProduct();
        $this->makeCoupon('WELCOME10', ['type' => 'percentage', 'value' => 10]);

        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['coupon_code' => 'WELCOME10']));

        $response->assertStatus(201)
            ->assertJsonPath('data.discount_amount', '10.00')
            ->assertJsonPath('data.total', '130.00');

        $orderId = $response->json('data.id');
        $this->assertDatabaseHas('coupon_redemptions', ['order_id' => $orderId]);
        $this->assertSame(1, \App\Models\Coupon::where('code', 'WELCOME10')->first()->used_count);
    }

    public function test_insufficient_stock_returns_409_and_rolls_back(): void
    {
        $product = $this->makeSellableProduct(100, 1);
        $this->makeCoupon('LIMIT1', ['usage_limit' => 1]);

        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'coupon_code' => 'LIMIT1',
        ]));

        $response->assertStatus(409);

        // Rollback كامل: لا طلب، لا استهلاك كوبون، لا تدقيق، مخزون ثابت
        $this->assertSame(0, Order::count());
        $this->assertSame(0, CouponRedemption::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(0, \App\Models\Coupon::where('code', 'LIMIT1')->first()->used_count);
    }

    public function test_expired_and_invalid_coupons_return_422(): void
    {
        $product = $this->makeSellableProduct();
        $this->makeCoupon('EXPIRED1', ['expires_at' => now()->subDay()->toDateString()]);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['coupon_code' => 'EXPIRED1']))
            ->assertStatus(422);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['coupon_code' => 'NOPE']))
            ->assertStatus(422);

        $this->assertSame(0, Order::count());
    }

    public function test_invalid_quantity_and_missing_fields_return_422(): void
    {
        $product = $this->makeSellableProduct();

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'items' => [['product_id' => $product->id, 'quantity' => 0]],
        ]))->assertStatus(422);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'items' => [['product_id' => 999999, 'quantity' => 1]],
        ]))->assertStatus(422);

        $this->postJson('/api/v1/checkout', [
            'customer' => ['name' => 'Maya'],
            'payment_method' => 'visa',
        ])->assertStatus(422);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['payment_method' => 'crypto']))
            ->assertStatus(422);

        $this->assertSame(0, Order::count());
    }

    public function test_instapay_requires_proof_and_accepts_uploaded_file(): void
    {
        Storage::fake('local');
        $product = $this->makeSellableProduct();

        // رفع ملف صورة صالح
        $upload = $this->postJson('/api/v1/checkout/upload-proof', [
            'proof' => UploadedFile::fake()->image('proof.png', 100, 100),
        ], ['Content-Type' => 'multipart/form-data']);

        $upload->assertStatus(201);
        $proofPath = $upload->json('proof_path');
        $this->assertNotNull($proofPath);
        $this->assertMatchesRegularExpression('/^proofs\/.+\.png$/', $proofPath);

        // إتمام الطلب بالإثبات
        $checkout = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'payment_method' => 'instapay',
            'proof_path' => $proofPath,
        ]));

        $checkout->assertStatus(201)
            ->assertJsonPath('data.payment_status', 'awaiting_proof');

        // بدون إثبات → 422
        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['payment_method' => 'instapay']))
            ->assertStatus(422);
    }

    public function test_malicious_proof_file_and_path_rejected(): void
    {
        Storage::fake('local');
        $product = $this->makeSellableProduct();

        // ملف غير صورة (محتوى خبيث بامتداد صورة)
        $this->postJson('/api/v1/checkout/upload-proof', [
            'proof' => UploadedFile::fake()->create('evil.png', 10, 'text/plain'),
        ], ['Content-Type' => 'multipart/form-data'])->assertStatus(422);

        // مسار خبيث في checkout
        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'payment_method' => 'instapay',
            'proof_path' => '../../etc/passwd',
        ]))->assertStatus(422);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'payment_method' => 'instapay',
            'proof_path' => 'data:image/png;base64,AAAA',
        ]))->assertStatus(422);

        $this->assertSame(0, Order::count());
    }

    public function test_fixed_coupon_capped_and_free_shipping(): void
    {
        // خصم ثابت يتجاوز subtotal → يُقيَّد بـ subtotal
        $product = $this->makeSellableProduct(50, 5);
        $this->makeCoupon('FIXED100', ['type' => 'fixed', 'value' => 100]);

        $response = $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, ['coupon_code' => 'FIXED100']));
        $response->assertStatus(201)
            ->assertJsonPath('data.discount_amount', '50.00')
            ->assertJsonPath('data.total', '40.00');

        // شحن مجاني فوق الحد (المقياس قبل الخصم)
        $expensive = $this->makeSellableProduct(600, 5);
        $free = $this->postJson('/api/v1/checkout', $this->checkoutPayload($expensive->id));
        $free->assertStatus(201)
            ->assertJsonPath('data.shipping_cost', '0.00')
            ->assertJsonPath('data.total', '600.00');
    }
}
