import type { ReactNode } from "react";

export function MetricCard({ label, value, icon, tone = "rose" }: { label: string; value: string; icon: ReactNode; tone?: "rose" | "sage" | "gold" }) {
  const tones = {
    rose: "bg-[#FFF0EC] text-[#C9184A]",
    sage: "bg-[#E7F0EE] text-[#2F6F73]",
    gold: "bg-[#F8EEDC] text-[#8F6B36]",
  };

  return (
    <article className="rounded-md border border-border bg-white p-5 shadow-sm">
      <div className={`grid h-11 w-11 place-items-center rounded-md ${tones[tone]}`}>{icon}</div>
      <p className="mt-5 text-sm font-semibold text-foreground/55">{label}</p>
      <p className="mt-1 font-display text-3xl font-bold">{value}</p>
    </article>
  );
}
