<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use App\Models\Order;

/**
 * OrderRepositoryInterface — وصول للبيانات فقط.
 * لا Business Logic (الانتقالات/التحقق من الحالة = Service لاحقًا)، لا Authorization.
 */
interface OrderRepositoryInterface
{
    public function find(int $id): ?Order;

    /** طلب مع علاقاته (items, payments, user, coupon, redemption) — فاتورة الأدمن. */
    public function findWithRelations(int $id, array $relations = []): ?Order;

    public function findByNumber(string $orderNumber): ?Order;

    /** طلب يملكه مستخدم محدد (user_id = ? AND id = ?) — الـService يمرر المستخدم المصادق عليه. */
    public function findOwnedBy(int $userId, int $orderId): ?Order;

    /**
     * قائمة أدمن الطلبات (AdminOrders): search (order_number/customer/email/city/governorate) + status.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateAdmin(array $filters, int $perPage = 20): LengthAwarePaginator;

    /** طلبات العميل (حساب العميل: user_id = ? ORDER BY placed_at DESC). */
    public function paginateByUser(int $userId, int $perPage = 20): LengthAwarePaginator;

    /** آخر N طلب (لوحة التحكم). */
    public function latestForDashboard(int $limit = 5): Collection;

    /** COUNT(*) لكل حالة — لوحة التحكم. */
    public function statusCounts(): Collection;

    /** SUM(total) لحالات محددة — الـService يقرر أي الحالات تُعد إيرادًا (مستبعد الملغي). */
    public function sumTotalByStatuses(array $statuses): ?string;

    public function count(): int;
}
