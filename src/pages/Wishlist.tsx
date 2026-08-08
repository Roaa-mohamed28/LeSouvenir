import { PageHero } from "../components/common/PageHero";
import { ProductGrid } from "../components/products/ProductGrid";
import { useStore } from "../context/StoreContext";

export function Wishlist() {
  const { products, wishlist } = useStore();
  const wished = products.filter((product) => wishlist.includes(product.id));

  return (
    <>
      <PageHero eyebrow="Wishlist" title="Saved for later" copy="Keep track of gifts, refills, and seasonal scents before they sell out." image="https://images.unsplash.com/photo-1512909006721-3d6018887383?w=1500&h=900&fit=crop&auto=format" />
      <section className="mx-auto max-w-7xl px-6 py-14 md:px-10">
        <ProductGrid products={wished} />
      </section>
    </>
  );
}
