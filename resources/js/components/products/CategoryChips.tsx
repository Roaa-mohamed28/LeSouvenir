import { Flame, Gift, Lamp, Lightbulb, Sparkles } from "lucide-react";
import { slugify } from "../../utils/format";

const optionIcons: Record<string, typeof Sparkles> = {
  "wax-melts": Sparkles,
  candles: Flame,
  "wax-burners": Lamp,
  tealights: Lightbulb,
  "gift-sets": Gift,
};

export function CategoryChips({
  options,
  selected,
  onChange,
}: {
  options: string[];
  selected: string;
  onChange: (value: string) => void;
}) {
  return (
    <div
      role="tablist"
      aria-label="Filter products by category"
      className="no-scrollbar -mx-4 flex snap-x gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:overflow-visible md:px-0"
    >
      {["All", ...options].map((option) => {
        const Icon = option === "All" ? undefined : optionIcons[slugify(option)];
        const isActive = selected === option;
        return (
          <button
            key={option}
            type="button"
            role="tab"
            aria-selected={isActive}
            onClick={() => onChange(option)}
            className={`relative flex shrink-0 snap-start items-center gap-2 rounded-full px-5 py-2.5 text-sm font-bold transition-all duration-300 active:scale-95 ${
              isActive
                ? "bg-[#C9184A] text-white shadow-md shadow-[#C9184A]/25"
                : "border border-border bg-white text-foreground/70 hover:border-[#C9184A]/35 hover:text-[#C9184A]"
            }`}
          >
            {Icon && <Icon size={15} />}
            <span>{option}</span>
          </button>
        );
      })}
    </div>
  );
}
