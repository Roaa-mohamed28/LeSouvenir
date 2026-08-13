import type { ReactNode } from "react";

export function SectionHeader({
  eyebrow,
  title,
  children,
  align = "left",
}: {
  eyebrow?: string;
  title: string;
  children?: ReactNode;
  align?: "left" | "center";
}) {
  return (
    <div className={align === "center" ? "mx-auto mb-12 max-w-2xl text-center" : "mb-10 max-w-2xl"}>
      {eyebrow && <p className="mb-3 text-xs font-bold uppercase tracking-[0.28em] text-[#C9184A]">{eyebrow}</p>}
      <h2 className="font-display text-3xl font-bold leading-tight text-foreground md:text-5xl">{title}</h2>
      {children && <div className="mt-4 text-base leading-7 text-foreground/65">{children}</div>}
    </div>
  );
}
