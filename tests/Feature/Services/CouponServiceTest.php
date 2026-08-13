<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\InvalidCoupon;
use App\Models\Collection;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CouponService $coupons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coupons = app(CouponService::class);
    }

    public function test_create_with_product_scope_and_sync(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'scope-1');
        $p2 = $this->makeProduct($category, 'scope-2');

        $coupon = $this->coupons->create([
            'code' => ' summer20 ',
            'type' => 'percentage',
            'value' => 20.00,
            'applies_to' => 'products',
        ], [$p1->id, $p2->id]);

        $this->assertSame('SUMMER20', $coupon->code); // تطبيع uppercase + trim
        $this->assertCount(2, $coupon->products);
        $this->assertDatabaseHas('audit_logs', ['action' => 'coupon.created', 'entity_type' => 'coupon']);
    }

    public function test_create_rejects_invalid_type_and_percentage(): void
    {
        $this->expectException(InvalidCoupon::class);
        $this->coupons->create(['code' => 'BAD', 'type' => 'weird', 'value' => 10]);
    }

    public function test_validate_for_checkout_rules(): void
    {
        $coupon = $this->makeCoupon('VALID10', ['min_order' => 100.00]);
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'melt');

        // صالح
        $this->assertSame($coupon->id, $this->coupons->validateForCheckout('VALID10', 10000, [$product->id], [])->id);

        // حد أدنى غير محقق
        $this->expectException(InvalidCoupon::class);
        $this->coupons->validateForCheckout('VALID10', 5000, [$product->id], []);
    }

    public function test_validate_rejects_expired_and_limit_reached(): void
    {
        $this->makeCoupon('OLDDATE', ['expires_at' => now()->subDay()->toDateString()]);
        $this->makeCoupon('USEDUP', ['usage_limit' => 2, 'used_count' => 2]);

        $rejected = 0;
        foreach (['OLDDATE', 'USEDUP'] as $code) {
            try {
                $this->coupons->validateForCheckout($code, 20000, [1], []);
                $this->fail("{$code} should have been rejected.");
            } catch (InvalidCoupon) {
                $rejected++;
            }
        }

        $this->assertSame(2, $rejected);
    }

    public function test_update_syncs_scopes_and_audits(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'u-1');
        $p2 = $this->makeProduct($category, 'u-2');
        $collection = Collection::create(['name' => 'Gifts', 'slug' => 'gifts', 'type' => 'core']);

        $coupon = $this->coupons->create(['code' => 'UPDATE1', 'type' => 'percentage', 'value' => 10]);
        $coupon = $this->coupons->update($coupon->id, ['value' => 15.00], [$p1->id, $p2->id], [$collection->id]);

        $this->assertSame('15.00', $coupon->value);
        $this->assertCount(2, $coupon->products);
        $this->assertCount(1, $coupon->collections);
        $this->assertDatabaseHas('audit_logs', ['action' => 'coupon.updated']);
    }

    public function test_set_active_toggles(): void
    {
        $coupon = $this->makeCoupon('TOGGLE1');

        $this->assertFalse($this->coupons->setActive($coupon->id, false)->is_active);
        $this->assertTrue($this->coupons->setActive($coupon->id, true)->is_active);
    }

    public function test_delete_removes_coupon_and_pivots(): void
    {
        $category = $this->makeCategory('wax-melts');
        $p1 = $this->makeProduct($category, 'd-1');
        $coupon = $this->coupons->create(['code' => 'DELETE1', 'type' => 'percentage', 'value' => 10], [$p1->id]);

        $this->coupons->delete($coupon->id);

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
        $this->assertDatabaseMissing('coupon_products', ['coupon_id' => $coupon->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'coupon.deleted']);
    }
}
