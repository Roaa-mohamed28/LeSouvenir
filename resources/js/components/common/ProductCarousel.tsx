import { useState, useRef, useEffect, useCallback } from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import type { Product } from "../../types";
import { ProductCard } from "./ProductCard";

interface ProductCarouselProps {
  products: Product[];
  title?: string;
}

export function ProductCarousel({ products }: ProductCarouselProps) {
  const scrollRef = useRef<HTMLDivElement>(null);
  const [canScrollLeft, setCanScrollLeft] = useState(false);
  const [canScrollRight, setCanScrollRight] = useState(true);
  const [activeIndex, setActiveIndex] = useState(0);

  const checkScroll = useCallback(() => {
    if (!scrollRef.current) return;
    const { scrollLeft, scrollWidth, clientWidth } = scrollRef.current;
    setCanScrollLeft(scrollLeft > 4);
    setCanScrollRight(scrollLeft + clientWidth < scrollWidth - 10);

    const cardWidth = 280; // approximate card width + gap
    const index = Math.round(scrollLeft / cardWidth);
    setActiveIndex(index);
  }, []);

  useEffect(() => {
    const el = scrollRef.current;
    if (!el) return;
    checkScroll();
    el.addEventListener("scroll", checkScroll, { passive: true });
    window.addEventListener("resize", checkScroll);
    return () => {
      el.removeEventListener("scroll", checkScroll);
      window.removeEventListener("resize", checkScroll);
    };
  }, [checkScroll, products]);

  const scrollBy = (direction: "left" | "right") => {
    if (!scrollRef.current) return;
    const container = scrollRef.current;
    const scrollAmount = container.clientWidth * 0.75;
    container.scrollBy({
      left: direction === "left" ? -scrollAmount : scrollAmount,
      behavior: "smooth",
    });
  };

  const scrollToCard = (index: number) => {
    if (!scrollRef.current) return;
    const container = scrollRef.current;
    const cardWidth = 280;
    container.scrollTo({
      left: index * cardWidth,
      behavior: "smooth",
    });
  };

  return (
    <div className="relative w-full">
      {/* Navigation Arrows (Desktop) */}
      <div className="absolute -top-16 right-0 hidden items-center gap-2 md:flex">
        <button
          type="button"
          onClick={() => scrollBy("left")}
          disabled={!canScrollLeft}
          className="grid h-10 w-10 place-items-center rounded-full border border-border bg-white text-foreground shadow-sm transition hover:bg-[#FFF0EC] hover:border-[#C9184A]/30 disabled:opacity-30 disabled:cursor-not-allowed"
          aria-label="Scroll left"
        >
          <ChevronLeft size={20} />
        </button>
        <button
          type="button"
          onClick={() => scrollBy("right")}
          disabled={!canScrollRight}
          className="grid h-10 w-10 place-items-center rounded-full border border-border bg-white text-foreground shadow-sm transition hover:bg-[#FFF0EC] hover:border-[#C9184A]/30 disabled:opacity-30 disabled:cursor-not-allowed"
          aria-label="Scroll right"
        >
          <ChevronRight size={20} />
        </button>
      </div>

      {/* Swipeable track */}
      <div
        ref={scrollRef}
        className="no-scrollbar flex gap-5 overflow-x-auto scroll-smooth py-3 px-1 snap-x snap-mandatory"
        style={{ scrollbarWidth: "none", msOverflowStyle: "none" }}
      >
        {products.map((product, index) => (
          <div
            key={product.id}
            className="w-[260px] sm:w-[280px] md:w-[290px] flex-shrink-0 snap-start"
          >
            <ProductCard product={product} index={index} />
          </div>
        ))}
      </div>

      {/* Dot Indicators */}
      {products.length > 1 && (
        <div className="mt-6 flex justify-center gap-2">
          {products.map((_, i) => (
            <button
              key={i}
              type="button"
              onClick={() => scrollToCard(i)}
              className={`h-2 rounded-full transition-all duration-300 ${
                i === activeIndex ? "w-6 bg-[#C9184A]" : "w-2 bg-[#C9184A]/30 hover:bg-[#C9184A]/60"
              }`}
              aria-label={`Go to slide ${i + 1}`}
            />
          ))}
        </div>
      )}
    </div>
  );
}
