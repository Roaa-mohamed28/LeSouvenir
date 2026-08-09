<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\InvalidOrderTransition;
use App\Exceptions\Domain\InvalidPaymentTransition;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orders = app(OrderService::class);
    }

    public function test_valid_order_transitions_flow(): void
    {
        $order = $this->makeOrder('LS-3001');

        $this->assertSame('preparing', $this->orders->changeStatus($order->id, 'preparing')->status);
        $this->assertSame('shipped', $this->orders->changeStatus($order->id, 'shipped')->status);
        $this->assertSame('delivered', $this->orders->changeStatus($order->id, 'delivered')->status);

        // delivered طرفية — أي تغيير يرفض
        $this->expectException(InvalidOrderTransition::class);
        $this->orders->changeStatus($order->id, 'cancelled');
    }

    public function test_cancel_allowed_from_pending_and_preparing_only(): void
    {
        $pending = $this->makeOrder('LS-3002');
        $this->assertSame('cancelled', $this->orders->cancel($pending->id)->status);

        $preparing = $this->makeOrder('LS-3003');
        $this->orders->changeStatus($preparing->id, 'preparing');
        $this->assertSame('cancelled', $this->orders->cancel($preparing->id)->status);
    }

    public function test_illegal_transitions_are_rejected(): void
    {
        $order = $this->makeOrder('LS-3004');

        // pending → delivered (قفزة) مرفوض
        try {
            $this->orders->changeStatus($order->id, 'delivered');
            $this->fail('Illegal transition should have been rejected.');
        } catch (InvalidOrderTransition) {
            // متوقع
        }

        // cancelled طرفية
        $this->orders->changeStatus($order->id, 'cancelled');
        try {
            $this->orders->changeStatus($order->id, 'preparing');
            $this->fail('Transition from cancelled should have been rejected.');
        } catch (InvalidOrderTransition) {
            // متوقع
        }

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_status_change_writes_audit_log(): void
    {
        $admin = $this->makeUser('admin@test.local');
        $order = $this->makeOrder('LS-3005');

        $this->orders->changeStatus($order->id, 'preparing', $admin->id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'order.status_changed',
            'entity_type' => 'order',
            'entity_id' => $order->id,
            'actor_id' => $admin->id,
            'actor_role' => 'admin',
        ]);

        $log = AuditLog::where('action', 'order.status_changed')->first();
        $this->assertSame('pending', $log->before_data['status']);
        $this->assertSame('preparing', $log->after_data['status']);
    }

    public function test_payment_verification_sets_verifier_and_syncs_order(): void
    {
        $admin = $this->makeUser('admin2@test.local');
        $order = $this->makeOrder('LS-3006');
        $order->payment_status = 'awaiting_proof'; // خارج $fillable — إسناد مباشر
        $order->save();

        $payment = new Payment();
        $payment->forceFill([
            'order_id' => $order->id,
            'method' => 'instapay',
            'amount' => 140.00,
            'status' => 'awaiting_proof',
            'proof_path' => 'proofs/shot.png',
        ]);
        $payment->save();

        $verified = $this->orders->verifyPayment($payment->id, $admin->id);

        $this->assertSame('verified', $verified->status);
        $this->assertSame($admin->id, $verified->verified_by);
        $this->assertNotNull($verified->verified_at);
        $this->assertSame('verified', $order->fresh()->payment_status);

        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.status_changed', 'entity_type' => 'payment']);
    }

    public function test_payment_transition_rules(): void
    {
        $order = $this->makeOrder('LS-3007');

        $payment = new Payment();
        $payment->forceFill(['order_id' => $order->id, 'method' => 'visa', 'amount' => 100.00, 'status' => 'pending']);
        $payment->save();

        // pending → failed مسموح
        $this->assertSame('failed', $this->orders->changePaymentStatus($payment->id, 'failed')->status);

        // failed طرفية
        try {
            $this->orders->changePaymentStatus($payment->id, 'verified');
            $this->fail('Transition from failed should have been rejected.');
        } catch (InvalidPaymentTransition) {
            // متوقع
        }

        // verified → refunded مسموح (مسار آخر)
        $order2 = $this->makeOrder('LS-3008');
        $payment2 = new Payment();
        $payment2->forceFill(['order_id' => $order2->id, 'method' => 'instapay', 'amount' => 100.00, 'status' => 'verified']);
        $payment2->save();

        $this->assertSame('refunded', $this->orders->changePaymentStatus($payment2->id, 'refunded')->status);

        // verified → failed مرفوض
        try {
            $this->orders->changePaymentStatus($payment2->id, 'failed');
            $this->fail('verified → failed should have been rejected.');
        } catch (InvalidPaymentTransition) {
            // متوقع
        }
    }

    public function test_find_owned_by_user(): void
    {
        $owner = $this->makeUser('owner@test.local');
        $other = $this->makeUser('intruder@test.local');

        $order = $this->makeOrder('LS-3009');
        $order->user_id = $owner->id;
        $order->save();

        $this->assertSame($order->id, $this->orders->findOwnedByUser($owner->id, $order->id)?->id);
        $this->assertNull($this->orders->findOwnedByUser($other->id, $order->id));
    }

    public function test_dashboard_metrics_exclude_cancelled_from_revenue(): void
    {
        $pending = $this->makeOrder('LS-3101');
        $pending->total = 100.00;
        $pending->save();

        $shipped = $this->makeOrder('LS-3102');
        $shipped->status = 'shipped';
        $shipped->total = 200.00;
        $shipped->save();

        $cancelled = $this->makeOrder('LS-3103');
        $cancelled->status = 'cancelled';
        $cancelled->total = 500.00;
        $cancelled->save();

        $metrics = $this->orders->dashboardMetrics();

        // الإيراد = 100 + 200 = 300 (الملغي مستبعد — قرار التصميم §1.2)
        $this->assertSame('300.00', $metrics['revenue']);
        $this->assertSame(3, $metrics['totalOrders']);

        $counts = collect($metrics['statusCounts'])->keyBy('status');
        $this->assertSame(1, (int) $counts->get('pending')?->total);
        $this->assertSame(1, (int) $counts->get('shipped')?->total);
        $this->assertSame(1, (int) $counts->get('cancelled')?->total);
    }
}
