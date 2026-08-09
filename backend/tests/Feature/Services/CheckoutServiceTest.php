<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\InsufficientStock;
use App\Exceptions\Domain\InvalidCoupon;
use App\Models\AuditLog;
use App\Models\Collection;
use App\Models\CouponRedemption;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CheckoutService $checkout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checkout = app(CheckoutService::class);

        // إعدادات الشحن (يقرأها الـCheckout من جدول settings — التصميم §2.2)
        Setting::updateOrInsert(
            ['key' => 'delivery'],
            ['value' => json_encode(['defaultShippingCost' => 65, 'freeShippingAbove' => 500]), 'updated_at' => now()]
        );

        Governorate::create([
            'name_en' => 'Cairo',
            'name_ar' => 'القاهرة',
            'shipping_cost' => 40.00,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function customerData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Maya Hassan',
            'email' => 'maya@example.com',
            'phone' => '01012345678',
            'secondary_phone' => null,
            'city' => 'Nasr City',
            'district' => 'District 7',
            'street_address' => '12 Main St',
        ], $overrides);
    }

    private function item(int $productId, int $quantity = 1, ?string $scent = null): array
    {
        return ['product_id' => $productId, 'quantity' => $quantity, 'scent_name' => $scent];
    }

    public function test_successful_checkout_with_percentage_coupon_and_governorate_shipping(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'rose-melt', ['price' => 100.00, 'stock_quantity' => 5]);
        $coupon = $this->makeCoupon('WELCOME10', ['type' => 'percentage', 'value' => 10.00]);

        $order = $this->checkout->checkout(
            [$this->item($product->id, 1)],
            $this->customerData(),
            'visa',
            'Cairo',
            'WELCOME10',
        );

        // مجاميع محسوبة خادميًا: subtotal 100 − خصم 10 + شحن 40 = 130
        $this->assertSame('LS-'.$order->id, $order->order_number);
        $this->assertSame('pending', $order->status);
        $this->assertSame('100.00', $order->subtotal);
        $this->assertSame('10.00', $order->discount_amount);
        $this->assertSame('40.00', $order->shipping_cost);
        $this->assertSame('130.00', $order->total);
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame('Maya Hassan', $order->customer_name);
        $this->assertSame('Cairo', $order->governorate_name);

        // عناصر الطلب (Snapshots)
        $item = $order->items->first();
        $this->assertSame($product->name, $item->product_name);
        $this->assertSame('100.00', $item->unit_price);
        $this->assertSame('100.00', $item->line_total);
        $this->assertSame(1, $item->quantity);

        // الدفع: visa بلا إثبات → pending
        $payment = $order->payments->first();
        $this->assertSame('visa', $payment->method);
        $this->assertSame('130.00', $payment->amount);
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->proof_path);

        // استهلاك الكوبون
        $this->assertSame(1, $coupon->fresh()->used_count);
        $redemption = CouponRedemption::where('order_id', $order->id)->first();
        $this->assertNotNull($redemption);
        $this->assertSame('10.00', $redemption->amount_applied);

        // المخزون نُقص
        $this->assertSame(4, $product->fresh()->stock_quantity);

        // تدقيق
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.created',
            'entity_type' => 'order',
            'entity_id' => $order->id,
        ]);
    }

    public function test_fixed_coupon_capped_at_subtotal(): void
    {
        $category = $this->makeCategory('candles');
        $product = $this->makeProduct($category, 'vanilla-candle', ['price' => 50.00, 'stock_quantity' => 3]);
        $this->makeCoupon('FIXED100', ['type' => 'fixed', 'value' => 100.00]);

        $order = $this->checkout->checkout(
            [$this->item($product->id, 1)],
            $this->customerData(),
            'visa',
            'Cairo',
            'FIXED100',
        );

        // خصم ثابت لا يتجاوز subtotal: min(100, 50) = 50
        $this->assertSame('50.00', $order->discount_amount);
        $this->assertSame('40.00', $order->total); // 50 − 50 + 40
    }

    public function test_free_shipping_above_threshold_before_discount(): void
    {
        $category = $this->makeCategory('gifts');
        // 3 × 200 = 600 ≥ freeShippingAbove (500) → شحن مجاني (المقياس قبل الخصم)
        $p1 = $this->makeProduct($category, 'gift-1', ['price' => 200.00, 'stock_quantity' => 5]);
        $p2 = $this->makeProduct($category, 'gift-2', ['price' => 200.00, 'stock_quantity' => 5]);
        $p3 = $this->makeProduct($category, 'gift-3', ['price' => 200.00, 'stock_quantity' => 5]);

        $order = $this->checkout->checkout(
            [$this->item($p1->id), $this->item($p2->id), $this->item($p3->id)],
            $this->customerData(),
            'visa',
            'Cairo',
        );

        $this->assertSame('600.00', $order->subtotal);
        $this->assertSame('0.00', $order->shipping_cost);
        $this->assertSame('600.00', $order->total);
    }

    public function test_instapay_requires_valid_proof_path(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'amber-melt', ['price' => 80.00, 'stock_quantity' => 5]);

        $this->expectException(InvalidArgumentException::class);
        $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'instapay',
            'Cairo',
            null,
            null, // لا إثبات → يجب أن يُرفض
        );
    }

    public function test_instapay_success_stores_proof_path_and_awaiting_proof(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'amber-melt', ['price' => 80.00, 'stock_quantity' => 5]);

        $order = $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'instapay',
            'Cairo',
            null,
            'proofs/abc123.png',
        );

        $payment = $order->payments->first();
        $this->assertSame('awaiting_proof', $payment->status);
        $this->assertSame('proofs/abc123.png', $payment->proof_path);
        $this->assertSame('awaiting_proof', $order->payment_status);
    }

    public function test_malicious_proof_paths_are_rejected(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'citrus-melt', ['price' => 80.00, 'stock_quantity' => 5]);

        foreach (['data:image/png;base64,AAAA', '../etc/passwd', '/etc/passwd', 'http://evil.com/x.png', 'proofs\\evil.png', 'proofs//x.png'] as $bad) {
            try {
                $this->checkout->checkout(
                    [$this->item($product->id)],
                    $this->customerData(),
                    'instapay',
                    'Cairo',
                    null,
                    $bad,
                );
                $this->fail("Proof path should have been rejected: {$bad}");
            } catch (InvalidArgumentException) {
                // متوقع — رُفض
            }
        }

        $this->assertSame(0, Order::count());
    }

    public function test_insufficient_stock_rolls_back_everything(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'last-one', ['price' => 100.00, 'stock_quantity' => 1]);
        $coupon = $this->makeCoupon('LIMIT1', ['usage_limit' => 1]);

        try {
            $this->checkout->checkout(
                [$this->item($product->id, 2)],
                $this->customerData(),
                'visa',
                'Cairo',
                'LIMIT1',
            );
            $this->fail('InsufficientStock should have been thrown.');
        } catch (InsufficientStock) {
            // متوقع
        }

        // لا طلب، لا استهلاك كوبون، لا تدقيق، المخزون كما هو
        $this->assertSame(0, Order::count());
        $this->assertSame(0, CouponRedemption::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_atomic_stock_decrement_never_goes_negative(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'atomic-stock', ['price' => 100.00, 'stock_quantity' => 3]);
        $repo = app(\App\Repositories\Contracts\ProductRepositoryInterface::class);

        // تسلسل تحديثات شرطية (CAS) — تحاكي طلبات متزامنة على آخر القطع
        $this->assertTrue($repo->decrementStockQuantity($product->id, 2));
        $this->assertSame(1, $product->fresh()->stock_quantity);

        $this->assertFalse($repo->decrementStockQuantity($product->id, 5)); // غير كافٍ
        $this->assertSame(1, $product->fresh()->stock_quantity);

        $this->assertTrue($repo->decrementStockQuantity($product->id, 1));
        $this->assertSame(0, $product->fresh()->stock_quantity);

        $this->assertFalse($repo->decrementStockQuantity($product->id, 1)); // صفر — لا سالب
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }

    public function test_untracked_stock_stays_null_and_is_available(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'no-track', ['price' => 50.00, 'stock_quantity' => null]);
        $repo = app(\App\Repositories\Contracts\ProductRepositoryInterface::class);

        $this->assertTrue($repo->decrementStockQuantity($product->id, 10));
        $this->assertNull($product->fresh()->stock_quantity);
    }

    public function test_expired_and_inactive_coupons_are_rejected(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'scented-melt', ['price' => 100.00, 'stock_quantity' => 5]);
        $this->makeCoupon('EXPIRED', ['expires_at' => now()->subDay()->toDateString()]);
        $this->makeCoupon('INACTIVE', ['is_active' => false]);

        foreach (['EXPIRED', 'INACTIVE'] as $code) {
            try {
                $this->checkout->checkout(
                    [$this->item($product->id)],
                    $this->customerData(),
                    'visa',
                    'Cairo',
                    $code,
                );
                $this->fail("Coupon {$code} should have been rejected.");
            } catch (InvalidCoupon) {
                // متوقع
            }
        }

        $this->assertSame(0, Order::count());
    }

    public function test_coupon_scope_products_must_match_cart(): void
    {
        $category = $this->makeCategory('wax-melts');
        $inScope = $this->makeProduct($category, 'in-scope', ['price' => 100.00, 'stock_quantity' => 5]);
        $outScope = $this->makeProduct($category, 'out-scope', ['price' => 100.00, 'stock_quantity' => 5]);

        $coupon = $this->makeCoupon('PROD10', ['applies_to' => 'products']);
        $coupon->products()->attach($inScope->id);

        // المنتج خارج النطاق → يجب أن يُرفض
        try {
            $this->checkout->checkout(
                [$this->item($outScope->id)],
                $this->customerData(),
                'visa',
                'Cairo',
                'PROD10',
            );
            $this->fail('Out-of-scope coupon should have been rejected.');
        } catch (InvalidCoupon) {
            // متوقع
        }

        // المنتج داخل النطاق → ينجح
        $order = $this->checkout->checkout(
            [$this->item($inScope->id)],
            $this->customerData(),
            'visa',
            'Cairo',
            'PROD10',
        );
        $this->assertSame('10.00', $order->discount_amount);
    }

    public function test_coupon_scope_collections_must_match_cart(): void
    {
        $category = $this->makeCategory('wax-melts');
        $collection = Collection::create(['name' => 'Signature', 'slug' => 'signature', 'type' => 'core']);

        $product = $this->makeProduct($category, 'signature-melt', ['price' => 100.00, 'stock_quantity' => 5]);
        $product->collections()->attach($collection->id);

        $other = $this->makeProduct($category, 'plain-melt', ['price' => 100.00, 'stock_quantity' => 5]);

        $coupon = $this->makeCoupon('COL10', ['applies_to' => 'collections']);
        $coupon->collections()->attach($collection->id);

        // منتج خارج المجموعة → رفض
        try {
            $this->checkout->checkout(
                [$this->item($other->id)],
                $this->customerData(),
                'visa',
                'Cairo',
                'COL10',
            );
            $this->fail('Out-of-scope collection coupon should have been rejected.');
        } catch (InvalidCoupon) {
            // متوقع
        }

        $order = $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'visa',
            'Cairo',
            'COL10',
        );
        $this->assertSame('10.00', $order->discount_amount);
    }

    public function test_coupon_min_order_and_usage_limit(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'melt', ['price' => 100.00, 'stock_quantity' => 20]);

        $minOrder = $this->makeCoupon('MIN200', ['min_order' => 200.00]);
        try {
            $this->checkout->checkout(
                [$this->item($product->id)], // subtotal 100 < 200
                $this->customerData(),
                'visa',
                'Cairo',
                'MIN200',
            );
            $this->fail('min_order coupon should have been rejected.');
        } catch (InvalidCoupon) {
            // متوقع
        }

        // حد الاستخدام: usage_limit=1 → أول طلب ينجح، والثاني يُرفض (الفشل الذرّي أيضًا)
        $limited = $this->makeCoupon('ONCE1', ['usage_limit' => 1]);
        $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'visa',
            'Cairo',
            'ONCE1',
        );
        $this->assertSame(1, $limited->fresh()->used_count);

        try {
            $this->checkout->checkout(
                [$this->item($product->id)],
                $this->customerData(['name' => 'Omar Ali', 'email' => 'omar@example.com']),
                'visa',
                'Cairo',
                'ONCE1',
            );
            $this->fail('Used-up coupon should have been rejected.');
        } catch (InvalidCoupon) {
            // متوقع
        }
    }

    public function test_coupon_one_time_per_user(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'melt', ['price' => 100.00, 'stock_quantity' => 20]);
        $user = $this->makeUser('same@user.com');
        $this->makeCoupon('ONCEPERUSER', ['usage_limit' => null]);

        $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'visa',
            'Cairo',
            'ONCEPERUSER',
            null,
            null,
            $user->id,
        );

        try {
            $this->checkout->checkout(
                [$this->item($product->id)],
                $this->customerData(),
                'visa',
                'Cairo',
                'ONCEPERUSER',
                null,
                null,
                $user->id,
            );
            $this->fail('Coupon reuse by the same user should have been rejected.');
        } catch (InvalidCoupon) {
            // متوقع
        }

        // لا طلب ثانٍ (ROLLBACK كامل)
        $this->assertSame(1, Order::count());
    }

    public function test_unknown_coupon_code_rejected(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'melt', ['price' => 100.00, 'stock_quantity' => 5]);

        $this->expectException(InvalidCoupon::class);
        $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'visa',
            'Cairo',
            'NOTEXIST',
        );
    }

    public function test_guest_checkout_and_empty_cart_rejection(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'guest-melt', ['price' => 100.00, 'stock_quantity' => 5]);

        // ضيف (userId null) — نجاح بلا user_id وبلا redemption.user_id
        $order = $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'visa',
            'Cairo',
        );
        $this->assertNull($order->user_id);
        $this->assertNull($order->redemption); // لا كوبون — لا استهلاك

        // سلة فارغة — رفض
        $this->expectException(InvalidArgumentException::class);
        $this->checkout->checkout([], $this->customerData(), 'visa', 'Cairo');
    }

    public function test_multiple_quantities_line_totals(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'bulk-melt', ['price' => 25.50, 'stock_quantity' => 10]);

        $order = $this->checkout->checkout(
            [$this->item($product->id, 3)],
            $this->customerData(),
            'visa',
            'Cairo',
        );

        // 25.50 × 3 = 76.50 + شحن 40 = 116.50
        $this->assertSame('76.50', $order->subtotal);
        $this->assertSame('116.50', $order->total);
        $this->assertSame('76.50', $order->items->first()->line_total);
    }

    public function test_default_shipping_cost_when_governorate_unknown(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'remote-melt', ['price' => 100.00, 'stock_quantity' => 5]);

        $order = $this->checkout->checkout(
            [$this->item($product->id)],
            $this->customerData(),
            'visa',
            'Nowhere',
        );

        // محافظة غير معروفة → defaultShippingCost (65)
        $this->assertSame('65.00', $order->shipping_cost);
        $this->assertSame('165.00', $order->total);
    }
}
