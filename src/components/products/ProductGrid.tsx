import type { Product } from "../../types";
import { ProductCard } from "../common/ProductCard";

export function ProductGrid({ products }: { products: Product[] }) {
  if (products.length === 0) {
    return <div className="rounded-md border border-border bg-card p-10 text-center font-semibold text-foreground/60">No products match these filters.</div>;
  }

  return (
    <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
      {products.map((product, index) => <ProductCard key={product.id} product={product} index={index} />)}
    </div>
  );
}
