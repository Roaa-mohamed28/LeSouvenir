import { useState, useId } from "react";
import { Check, ChevronDown, ChevronUp, Search, Sparkles } from "lucide-react";
import { motion, AnimatePresence } from "motion/react";
import type { ScentVariant } from "../../types";

interface ExpandableScentListProps {
  scents: ScentVariant[];
  selectedScent: string | null;
  onSelectScent: (scentName: string) => void;
  hasError?: boolean;
}

export function ExpandableScentList({
  scents,
  selectedScent,
  onSelectScent,
  hasError = false,
}: ExpandableScentListProps) {
  const [isExpanded, setIsExpanded] = useState(false);
  const [searchQuery, setSearchQuery] = useState("");
  const searchInputId = useId();

  if (!scents || scents.length === 0) return null;

  // Filter scents if user typed a query
  const filteredScents = scents.filter((s) =>
    s.name.toLowerCase().includes(searchQuery.toLowerCase().trim()),
  );

  // If search is active or list is expanded, show all filtered. Otherwise show first 6.
  const isSearching = searchQuery.trim().length > 0;
  const visibleScents = isExpanded || isSearching ? filteredScents : filteredScents.slice(0, 6);
  const hiddenCount = filteredScents.length - 6;

  return (
    <div
      className={`rounded-2xl border p-5 transition-all duration-300 ${
        hasError
          ? "border-[#C9184A] bg-[#FFF0EC]/60 ring-2 ring-[#C9184A]/30"
          : "border-border bg-card/60"
      }`}
    >
      <div className="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
          <label className="flex items-center gap-1.5 font-display text-lg font-bold text-foreground">
            <span>Choose Your Scent</span>
            <span className="text-[#C9184A] text-sm">*</span>
          </label>
          <p className="text-xs text-foreground/60">
            {selectedScent ? (
              <span className="font-semibold text-[#C9184A]">Selected: {selectedScent}</span>
            ) : (
              "Select a signature fragrance variant before adding to cart"
            )}
          </p>
        </div>
        {scents.length > 0 && (
          <span className="rounded-full bg-[#FFF0EC] px-3 py-1 text-xs font-bold text-[#C9184A]">
            {scents.length} Available Scents
          </span>
        )}
      </div>

      {/* Optional Search Field for large scent catalogs (> 8 scents) */}
      {scents.length > 8 && (
        <div className="relative mb-4">
          <label htmlFor={searchInputId} className="sr-only">
            Search for a scent
          </label>
          <Search size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-foreground/45" />
          <input
            id={searchInputId}
            type="text"
            placeholder="Search for a scent..."
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            className="h-11 w-full rounded-xl border border-border bg-white pl-10 pr-4 text-sm font-medium text-foreground transition focus:border-[#C9184A] focus:outline-none focus:ring-2 focus:ring-[#C9184A]/20 placeholder:text-foreground/40"
          />
          {searchQuery && (
            <button
              type="button"
              onClick={() => setSearchQuery("")}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-foreground/50 hover:text-[#C9184A]"
            >
              Clear
            </button>
          )}
        </div>
      )}

      {/* Scent Chips Grid */}
      <motion.div layout className="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
        <AnimatePresence initial={false}>
          {visibleScents.map((scent) => {
            const isSelected = selectedScent === scent.name;
            return (
              <motion.button
                key={scent.id || scent.name}
                type="button"
                layout
                initial={{ opacity: 0, scale: 0.95 }}
                animate={{ opacity: 1, scale: 1 }}
                exit={{ opacity: 0, scale: 0.95 }}
                whileHover={{ scale: 1.02 }}
                whileTap={{ scale: 0.96 }}
                transition={{ duration: 0.2 }}
                onClick={() => onSelectScent(scent.name)}
                className={`relative flex min-h-[48px] items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-semibold transition-all duration-200 ${
                  isSelected
                    ? "bg-[#C9184A] text-white shadow-md shadow-[#C9184A]/20 ring-2 ring-[#C9184A]/40"
                    : "border border-border bg-white text-foreground hover:border-[#C9184A]/40 hover:bg-[#FFF0EC]"
                }`}
                aria-pressed={isSelected}
              >
                <span className="truncate pr-1">{scent.name}</span>
                {isSelected ? (
                  <span className="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-white/25 text-white">
                    <Check size={13} strokeWidth={3} />
                  </span>
                ) : (
                  <Sparkles size={13} className="shrink-0 opacity-0 transition group-hover:opacity-100 text-[#C9184A]" />
                )}
              </motion.button>
            );
          })}
        </AnimatePresence>
      </motion.div>

      {/* Friendly empty message if search returns nothing */}
      {filteredScents.length === 0 && (
        <div className="my-4 rounded-xl border border-dashed border-border bg-white p-6 text-center text-sm text-foreground/60">
          No scents match &quot;<span className="font-semibold text-foreground">{searchQuery}</span>&quot; ✨
        </div>
      )}

      {/* Expand / Collapse Toggle Button */}
      {!isSearching && hiddenCount > 0 && (
        <div className="mt-4 text-center">
          <button
            type="button"
            onClick={() => setIsExpanded(!isExpanded)}
            aria-expanded={isExpanded}
            className="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-[#C9184A]/25 bg-[#FFF0EC] px-5 py-2 text-sm font-bold text-[#C9184A] shadow-sm transition hover:bg-[#C9184A] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#C9184A]/30 active:scale-95"
          >
            <span>{isExpanded ? "Show Less" : `Show All Scents (${scents.length})`}</span>
            <motion.span
              animate={{ rotate: isExpanded ? 180 : 0 }}
              transition={{ duration: 0.3 }}
              className="inline-block"
            >
              {isExpanded ? <ChevronUp size={16} /> : <ChevronDown size={16} />}
            </motion.span>
          </button>
        </div>
      )}
    </div>
  );
}
