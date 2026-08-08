import { useMemo } from "react";
import type { Product } from "../types";
import { slugify } from "../utils/format";

interface Filters {
  category?: string;
  query?: string;
  sort?: "default" | "price-asc" | "price-desc";
}

export function useFilteredProducts(products: Product[], filters: Filters) {
  return useMemo(() => {
    const query = filters.query?.trim().toLowerCase() ?? "";

    const filtered = products.filter((product) => {
      // Category matching is slug-based so admin renames stay in sync with product data.
      const matchesCategory =
        !filters.category ||
        filters.category === "All" ||
        slugify(product.category) === slugify(filters.category);
      const matchesQuery =
        !query ||
        [product.name, product.subtitle, product.category, product.description].some((field) =>
          field.toLowerCase().includes(query),
        );
      return matchesCategory && matchesQuery;
    });

    if (filters.sort === "price-asc") return [...filtered].sort((a, b) => a.price - b.price);
    if (filters.sort === "price-desc") return [...filtered].sort((a, b) => b.price - a.price);
    return filtered;
  }, [products, filters.category, filters.query, filters.sort]);
}
