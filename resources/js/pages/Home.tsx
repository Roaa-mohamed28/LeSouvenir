import { useStore } from "../context/StoreContext";
import { CategoryCards } from "../components/home/CategoryCards";
import { CollectionsPreview } from "../components/home/CollectionsPreview";
import { FeaturedProducts } from "../components/home/FeaturedProducts";
import { Hero } from "../components/home/Hero";
import { ReviewsSection } from "../components/home/ReviewsSection";
import { Testimonials } from "../components/home/Testimonials";

export function Home() {
  const { settings } = useStore();
  const bannerImage = settings.homepage.bannerImage;

  return (
    <>
      <Hero />
      {bannerImage && (
        <section className="relative h-56 w-full overflow-hidden md:h-80">
          <img src={bannerImage} alt="Le Souvenir seasonal banner" className="h-full w-full object-cover" />
        </section>
      )}
      <CategoryCards />
      <FeaturedProducts />
      <CollectionsPreview />
      <Testimonials />
      <ReviewsSection />
    </>
  );
}
