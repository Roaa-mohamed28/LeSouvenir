import { useState } from "react";
import { ChevronDown, Flame, Sparkles, HelpCircle } from "lucide-react";
import type { FAQItem } from "../../types";

interface FAQAccordionProps {
  item: FAQItem;
  defaultOpen?: boolean;
}

export function FAQAccordion({ item, defaultOpen = false }: FAQAccordionProps) {
  const [isOpen, setIsOpen] = useState(defaultOpen);

  const IconComponent =
    item.icon === "flame" ? Flame : item.icon === "sparkles" ? Sparkles : HelpCircle;

  return (
    <div className="overflow-hidden rounded-xl border border-border bg-card shadow-sm transition-all duration-300 hover:border-[#C9184A]/30 hover:shadow-md">
      <button
        type="button"
        onClick={() => setIsOpen(!isOpen)}
        className="flex w-full items-center justify-between gap-4 bg-[#FFF8F5] p-5 text-left transition hover:bg-[#FFF0EC]"
        aria-expanded={isOpen}
      >
        <div className="flex items-center gap-3.5">
          <div className="grid h-10 w-10 place-items-center rounded-lg bg-[#C9184A]/10 text-[#C9184A]">
            <IconComponent size={20} />
          </div>
          <div>
            <h3 className="font-display text-xl font-bold text-foreground">{item.titleEn}</h3>
            <p dir="rtl" className="text-sm font-semibold text-[#2F6F73] font-arabic mt-0.5">
              {item.titleAr}
            </p>
          </div>
        </div>
        <div
          className={`grid h-8 w-8 place-items-center rounded-full bg-white text-foreground/70 transition-transform duration-300 ${
            isOpen ? "rotate-180 bg-[#C9184A] text-white" : ""
          }`}
        >
          <ChevronDown size={18} />
        </div>
      </button>

      {isOpen && (
        <div className="border-t border-border/60 p-6">
          <div className="grid gap-8 md:grid-cols-2">
            {/* English Section (LTR) */}
            <div dir="ltr" className="text-left">
              <h4 className="mb-3 text-xs font-bold uppercase tracking-[0.2em] text-[#C9184A]">
                English Instructions
              </h4>
              <ol className="grid gap-3 text-sm leading-6 text-foreground/80">
                {item.stepsEn.map((step, idx) => (
                  <li key={idx} className="flex gap-3">
                    <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#FFF0EC] text-xs font-bold text-[#C9184A]">
                      {idx + 1}
                    </span>
                    <span>{step}</span>
                  </li>
                ))}
              </ol>
            </div>

            {/* Arabic Section (RTL) */}
            <div dir="rtl" className="text-right border-t pt-6 md:border-t-0 md:border-r md:pr-6 md:pt-0">
              <h4 className="mb-3 text-xs font-bold uppercase tracking-[0.2em] text-[#2F6F73] font-arabic">
                تعليمات الاستخدام بالعربية
              </h4>
              <ol className="grid gap-3 text-sm leading-7 text-foreground/80 font-arabic">
                {item.stepsAr.map((step, idx) => (
                  <li key={idx} className="flex gap-3">
                    <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#2F6F73]/10 text-xs font-bold text-[#2F6F73]">
                      {idx + 1}
                    </span>
                    <span>{step}</span>
                  </li>
                ))}
              </ol>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
