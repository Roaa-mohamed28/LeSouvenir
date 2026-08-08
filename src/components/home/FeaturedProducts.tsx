import { Link } from "react-router";
import { ArrowRight } from "lucide-react";
import { useStore } from "../../context/StoreContext";
import { ProductCarousel } from "../common/ProductCarousel";
import { SectionHeader } from "../common/SectionHeader";

export function FeaturedProducts() {
  const { products } = useStore();
  const bestSellers = products.filter((product) => product.badge === "Best Seller" || product.featured);

  return (
    <section className="bg-[#FFF8F5] px-6 py-16 md:px-10 overflow-hidden">
      <div className="mx-auto max-w-7xl">
        <div className="flex flex-wrap items-end justify-between gap-5 mb-8">
          <SectionHeader eyebrow="Most Loved Fragrances" title="Best Sellers" />
          <Link to="/shop" className="inline-flex items-center gap-2 text-sm font-bold text-[#C9184A] hover:underline">
            <span>View all products</span>
            <ArrowRight size={15} />
          </Link>
        </div>

        <ProductCarousel products={bestSellers} />
      </div>
    </section>
  );
}
