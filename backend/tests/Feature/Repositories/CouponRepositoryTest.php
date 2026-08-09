<?php

namespace Tests\Feature\Repositories;

use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Repositories\CouponRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CouponRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CouponRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(CouponRepositoryInterface::class);
    }

    public function test_find_by_code(): void
    {
        $this->makeCoupon('WELCOME10');

        $this->assertSame('WELCOME10', $this->repo->findByCode('WELCOME10')?->code);
        $this->assertNull($this->repo->findByCode('NOPE'));
    }

    public function test_find_active_by_code_for_update_excludes_inactive_and_loads_scope(): void
    {
        $active = $this->makeCoupon('ACTIVE10');
        $this->makeCoupon('INACTIVE10', ['is_active' => false]);

        $found = $this->repo->findActiveByCodeForUpdate('ACTIVE10');
        $this->assertSame($active->id, $found?->id);
        $this->assertTrue($found->relationLoaded('products'));
        $this->assertTrue($found->relationLoaded('collections'));

        $this->assertNull($this->repo->findActiveByCodeForUpdate('INACTIVE10'));
    }

    public function test_increment_used_count_without_limit_always_succeeds(): void
    {
        $coupon = $this->makeCoupon('UNLIMITED', ['usage_limit' => null, 'used_count' => 0]);

        $this->assertTrue($this->repo->incrementUsedCount($coupon->id));
        $this->assertTrue($this->repo->incrementUsedCount($coupon->id));
        $this->assertSame(2, (int) $coupon->fresh()->used_count);
    }

    public function test_increment_used_count_stops_at_usage_limit(): void
    {
        $coupon = $this->makeCoupon('LIMITED', ['usage_limit' => 3, 'used_count' => 2]);

        $this->assertTrue($this->repo->incrementUsedCount($coupon->id));
        $this->assertSame(3, (int) $coupon->fresh()->used_count);

        // عند الحد — لا زيادة ولا نجاح (يمنع تجاوز usage_limit تحت التزامن)
        $this->assertFalse($this->repo->incrementUsedCount($coupon->id));
        $this->assertSame(3, (int) $coupon->fresh()->used_count);
    }

    public function test_paginate_admin_search(): void
    {
        $this->makeCoupon('WELCOME10');
        $this->makeCoupon('WELCOME15');
        $this->makeCoupon('GIFT15');

        $result = $this->repo->paginateAdmin('WELCOME');
        $this->assertSame(2, $result->total());

        $all = $this->repo->paginateAdmin(null);
        $this->assertSame(3, $all->total());
    }
}
