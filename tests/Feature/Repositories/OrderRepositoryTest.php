<?php

namespace Tests\Feature\Repositories;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\OrderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class OrderRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private OrderRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(OrderRepositoryInterface::class);
    }

    public function test_find_by_number_and_with_relations(): void
    {
        $order = $this->makeOrder('LS-1001');

        $this->assertSame($order->id, $this->repo->findByNumber('LS-1001')?->id);
        $this->assertNull($this->repo->findByNumber('LS-0000'));

        $withItems = $this->repo->findWithRelations($order->id, ['items', 'payments']);
        $this->assertTrue($withItems->relationLoaded('items'));
        $this->assertTrue($withItems->relationLoaded('payments'));
    }

    public function test_find_owned_by_returns_only_the_users_order(): void
    {
        $owner = $this->makeUser('owner@test.local');
        $other = $this->makeUser('other@test.local');

        $ownOrder = $this->makeOrder('LS-1002', ['customer_name' => 'Owner']);
        $ownOrder->user_id = $owner->id;
        $ownOrder->save();

        $otherOrder = $this->makeOrder('LS-1003', ['customer_name' => 'Other']);
        $otherOrder->user_id = $other->id;
        $otherOrder->save();

        $this->assertSame($ownOrder->id, $this->repo->findOwnedBy($owner->id, $ownOrder->id)?->id);
        $this->assertNull($this->repo->findOwnedBy($owner->id, $otherOrder->id));
    }

    public function test_paginate_admin_search_and_status_filter(): void
    {
        $this->makeOrder('LS-2001', ['customer_name' => 'Maya Hassan', 'city' => 'Nasr City']);
        $pending = $this->makeOrder('LS-2002', ['customer_name' => 'Omar Ali', 'city' => 'Giza']);
        $pending->status = 'preparing';
        $pending->save();

        $byCustomer = $this->repo->paginateAdmin(['search' => 'Maya']);
        $this->assertSame(1, $byCustomer->total());

        $byCity = $this->repo->paginateAdmin(['search' => 'Giza']);
        $this->assertSame(1, $byCity->total());

        $byStatus = $this->repo->paginateAdmin(['status' => 'preparing']);
        $this->assertSame(1, $byStatus->total());
    }

    public function test_paginate_by_user(): void
    {
        $user = $this->makeUser('buyer@test.local');
        $orderA = $this->makeOrder('LS-3001');
        $orderA->user_id = $user->id;
        $orderA->save();
        $orderB = $this->makeOrder('LS-3002');
        $orderB->user_id = $user->id;
        $orderB->save();

        $result = $this->repo->paginateByUser($user->id);
        $this->assertSame(2, $result->total());
    }

    public function test_dashboard_aggregates(): void
    {
        // total خارج $fillable — يُضبط بإسناد مباشر (كما في معاملة الـCheckout)
        $a = $this->makeOrder('LS-4001');
        $a->total = 100.00;
        $a->save();

        $b = $this->makeOrder('LS-4002');
        $b->status = 'cancelled';
        $b->total = 50.00;
        $b->save();

        $counts = $this->repo->statusCounts();
        $this->assertSame(1, (int) $counts->firstWhere('status', 'pending')->total);
        $this->assertSame(1, (int) $counts->firstWhere('status', 'cancelled')->total);

        // الإيراد حسب الحالات المختارة — الـService يقرر استبعاد الملغي
        $this->assertSame('100.00', (string) $this->repo->sumTotalByStatuses(['pending']));
        $this->assertSame('150.00', (string) $this->repo->sumTotalByStatuses(['pending', 'cancelled']));
        $this->assertNull($this->repo->sumTotalByStatuses([]));
    }

    public function test_latest_for_dashboard_limits_and_orders(): void
    {
        // placed_at بدقة الثانية في MariaDB — نضبط أوقاتًا مختلفة لإزالة التعادل
        $orders = [];
        foreach (['LS-5001', 'LS-5002', 'LS-5003', 'LS-5004'] as $i => $number) {
            $order = $this->makeOrder($number);
            $order->placed_at = now()->addMinutes($i);
            $order->save();
            $orders[] = $order;
        }

        $latest = $this->repo->latestForDashboard(3);
        $this->assertCount(3, $latest);
        $this->assertSame('LS-5004', $latest->first()->order_number);
    }
}
