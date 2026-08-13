import { useEffect, useRef, useState } from "react";
import { ArrowRight, Banknote, CheckCheck, Clock, Hourglass, PackageCheck, ShoppingCart, Users } from "lucide-react";
import { Link } from "react-router";
import { AdminHeader } from "../../components/admin/AdminHeader";
import { AdminTable, AdminTd, AdminTh, AdminTHead } from "../../components/admin/AdminTable";
import { OrderStatusBadge } from "../../components/admin/StatusBadge";
import { MetricCard } from "../../components/admin/MetricCard";
import { useStore } from "../../context/StoreContext";
import { formatCurrency, formatDate } from "../../utils/format";
import { findArrivedOrderIds } from "../../utils/adminDashboardSync";
import type { Order } from "../../types";

export function AdminDashboard() {
  const { orders, customers } = useStore();

  // تمييز الطلبات التي وصلت حديثًا أثناء فتح الـDashboard (استطلاع 30 ثانية):
  // وميض/انزلاق لطيف مرة واحدة، مع احترام prefers-reduced-motion (لا حركة إطلاقًا).
  const [newOrderIds, setNewOrderIds] = useState<Set<string>>(new Set());
  const prevOrdersRef = useRef<Order[] | null>(null);
  useEffect(() => {
    if (prevOrdersRef.current === null) {
      prevOrdersRef.current = orders; // أول تحميل — لا نُفلش الطلبات الموجودة أصلًا
      return;
    }
    const arrived = findArrivedOrderIds(prevOrdersRef.current, orders);
    if (arrived.length > 0) {
      setNewOrderIds((current) => {
        const next = new Set(current);
        arrived.forEach((id) => next.add(id));
        return next;
      });
    }
    prevOrdersRef.current = orders;
  }, [orders]);
  // الإيراد يستبعد الملغي — قرار التصميم §1.2 (يطابق مقاييس الـBackend)
  const revenue = orders
    .filter((order) => order.status !== "Cancelled")
    .reduce((sum, order) => sum + order.total, 0);
  const pending = orders.filter((order) => order.status === "Pending").length;
  const preparing = orders.filter((order) => order.status === "Preparing").length;
  const delivered = orders.filter((order) => order.status === "Delivered").length;
  const latestOrders = [...orders]
    .sort((a, b) => (a.date < b.date ? 1 : -1))
    .slice(0, 5);

  return (
    <>
      <AdminHeader title="Dashboard" copy="A calm, clear view of your store — revenue, orders, and what needs your attention today." />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <MetricCard label="Total Revenue" value={formatCurrency(revenue)} icon={<Banknote size={20} />} />
        <MetricCard label="Total Orders" value={String(orders.length)} icon={<ShoppingCart size={20} />} tone="sage" />
        <MetricCard label="Total Customers" value={String(customers.length)} icon={<Users size={20} />} tone="gold" />
        <MetricCard label="Pending Orders" value={String(pending)} icon={<Hourglass size={20} />} />
        <MetricCard label="Processing Orders" value={String(preparing)} icon={<Clock size={20} />} tone="sage" />
        <MetricCard label="Delivered Orders" value={String(delivered)} icon={<PackageCheck size={20} />} tone="gold" />
      </div>

      <div className="mt-8">
        <div className="mb-4 flex items-center justify-between">
          <h2 className="font-display text-2xl font-bold text-foreground">Latest Orders</h2>
          <Link
            to="/admin/orders"
            className="inline-flex items-center gap-1.5 text-sm font-bold text-[#C9184A] transition hover:underline"
          >
            View all <ArrowRight size={15} />
          </Link>
        </div>
        {latestOrders.length === 0 ? (
          <div className="rounded-lg border border-border bg-white p-10 text-center text-sm text-foreground/55">
            No orders yet — they will appear here as customers check out.
          </div>
        ) : (
          <AdminTable minWidth={640}>
            <AdminTHead>
              <AdminTh>Order ID</AdminTh>
              <AdminTh>Customer</AdminTh>
              <AdminTh>Date</AdminTh>
              <AdminTh>Total</AdminTh>
              <AdminTh>Status</AdminTh>
            </AdminTHead>
            <tbody className="divide-y divide-border">
              {latestOrders.map((order) => (
                <tr
                  key={order.id}
                  onAnimationEnd={() =>
                    setNewOrderIds((current) => {
                      const next = new Set(current);
                      next.delete(order.id);
                      return next;
                    })
                  }
                  className={`transition hover:bg-[#FFF8F5]/60 ${newOrderIds.has(order.id) ? "order-arrival" : ""}`}
                >
                  <AdminTd className="font-bold text-foreground">{order.id}</AdminTd>
                  <AdminTd className="font-semibold">{order.customer}</AdminTd>
                  <AdminTd className="text-foreground/70">{formatDate(order.date)}</AdminTd>
                  <AdminTd className="font-bold text-[#C9184A]">{formatCurrency(order.total)}</AdminTd>
                  <AdminTd><OrderStatusBadge status={order.status} /></AdminTd>
                </tr>
              ))}
            </tbody>
          </AdminTable>
        )}
        <p className="mt-3 flex items-center gap-1.5 text-xs font-semibold text-foreground/50">
          <CheckCheck size={14} className="text-[#2F6F73]" /> Orders placed through the website appear here instantly.
        </p>
      </div>
    </>
  );
}
