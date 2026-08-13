import { Package, UserRound } from "lucide-react";
import { useStore } from "../context/StoreContext";
import { formatCurrency } from "../utils/format";

export function Profile() {
  const { myOrders } = useStore();

  return (
    <section className="mx-auto max-w-6xl px-6 py-16 md:px-10">
      <h1 className="font-display text-5xl font-bold">Profile</h1>
      <div className="mt-8 grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside className="rounded-md border border-border bg-card p-6">
          <UserRound className="text-[#C9184A]" size={34} />
          <h2 className="mt-4 font-display text-2xl font-bold">Demo Customer</h2>
          <p className="text-foreground/60">demo@lesouvenir.com</p>
        </aside>
        <div className="grid gap-4">
          {myOrders.slice(0, 3).map((order) => (
            <article key={order.id} className="flex flex-wrap items-center justify-between gap-4 rounded-md border border-border bg-card p-5">
              <div className="flex items-center gap-4">
                <Package className="text-[#2F6F73]" />
                <div>
                  <h2 className="font-bold">{order.id}</h2>
                  <p className="text-sm text-foreground/58">{order.items} items · {order.status}</p>
                </div>
              </div>
              <span className="font-bold">{formatCurrency(order.total)}</span>
            </article>
          ))}
        </div>
      </div>
    </section>
  );
}
