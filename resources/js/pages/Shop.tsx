import { useEffect, useMemo, useState } from "react";
import { ArrowUpDown } from "lucide-react";
import { useSearchParams } from "react-router";
import { PageHero } from "../components/common/PageHero";
import { CategoryChips } from "../components/products/CategoryChips";
import { ProductGrid } from "../components/products/ProductGrid";
import { ProductGridSkeleton } from "../components/products/ProductGridSkeleton";
import { SearchBar } from "../components/products/SearchBar";
import { useStore } from "../context/StoreContext";
import { useFilteredProducts } from "../hooks/useFilteredProducts";
import { slugify } from "../utils/format";

type SortOption = "default" | "price-asc" | "price-desc";

/** Normalizes a `?category=` value (display name or slug) back to an active category name. */
function resolveCategory(value: string | null, names: string[]): string {
  if (!value) return "All";
  const match = names.find((name) => slugify(name) === slugify(value));
  return match ?? "All";
}

export function Shop() {
  const { products, categoryCards } = useStore();
  const [searchParams] = useSearchParams();
  const activeCategories = useMemo(
    () => categoryCards.filter((card) => !card.archived).map((card) => card.name),
    [categoryCards],
  );
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState(() => resolveCategory(searchParams.get("category"), activeCategories));
  const [sort, setSort] = useState<SortOption>("default");
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const timer = setTimeout(() => setLoading(false), 450);
    return () => clearTimeout(timer);
  }, []);

  useEffect(() => {
    setCategory(resolveCategory(searchParams.get("category"), activeCategories));
  }, [searchParams, activeCategories]);

  const filtered = useFilteredProducts(products, { category, query, sort });

  const grid = useMemo(
    () => (loading ? <ProductGridSkeleton count={9} /> : <ProductGrid products={filtered} />),
    [loading, filtered],
  );

  return (
    <>
      <PageHero
        eyebrow="Shop"
        title={category !== "All" ? category : "Shop all home fragrance"}
        copy="Browse wax melts, candles, burners, tealights, and curated gift sets — filtered by the category that fits your mood."
        image="https://images.unsplash.com/photo-1603006905003-be475563bc59?w=1500&h=900&fit=crop&auto=format"
      />
      <section className="mx-auto max-w-7xl px-4 py-10 md:px-10 md:py-14">
        <CategoryChips options={activeCategories} selected={category} onChange={setCategory} />

        <div className="mb-6 mt-6 grid gap-3 md:grid-cols-[1fr_auto] md:items-center">
          <SearchBar value={query} onChange={setQuery} />
          <div className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm font-semibold text-foreground/60">{filtered.length} products</p>
            <label className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-foreground/55">
              <ArrowUpDown size={14} />
              <select
                value={sort}
                onChange={(event) => setSort(event.target.value as SortOption)}
                className="h-11 rounded-md border border-border bg-white px-3 text-sm font-semibold normal-case tracking-normal text-foreground outline-none focus:border-[#C9184A] focus:ring-2 focus:ring-[#C9184A]/15"
              >
                <option value="default">Featured</option>
                <option value="price-asc">Price: low to high</option>
                <option value="price-desc">Price: high to low</option>
              </select>
            </label>
          </div>
        </div>

        {grid}
      </section>
    </>
  );
}
