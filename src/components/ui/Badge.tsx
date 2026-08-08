import type { ReactNode } from "react";

export type BadgeTone = "rose" | "sage" | "gold" | "neutral" | "blue" | "red" | "emerald" | "violet";

export function Badge({ children, tone = "rose" }: { children: ReactNode; tone?: BadgeTone }) {
  const tones: Record<BadgeTone, string> = {
    rose: "bg-[#FFF0EC] text-[#C9184A]",
    sage: "bg-[#E7F0EE] text-[#2F6F73]",
    gold: "bg-[#F8EEDC] text-[#8F6B36]",
    neutral: "bg-[#F5EDE8] text-foreground/70",
    blue: "bg-[#E8EFFA] text-[#3D5A80]",
    red: "bg-[#FBEAEA] text-[#A43A3A]",
    emerald: "bg-[#E3F2E9] text-[#2E7D57]",
    violet: "bg-[#EFEAF8] text-[#6B4FA0]",
  };

  return <span className={`inline-flex rounded-md px-2.5 py-1 text-xs font-bold ${tones[tone]}`}>{children}</span>;
}
