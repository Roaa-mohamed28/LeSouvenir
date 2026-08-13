import { SectionHeader } from "../common/SectionHeader";
import { CategoryCard } from "../common/CategoryCard";
import { useStore } from "../../context/StoreContext";

export function CategoryCards() {
  const { categoryCards } = useStore();
  const activeCards = categoryCards.filter((card) => !card.archived);

  if (activeCards.length === 0) return null;

  return (
    <section className="mx-auto max-w-7xl px-6 py-20 md:px-10">
      <SectionHeader eyebrow="Browse by Category" title="Find your scent story" align="center" />
      <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        {activeCards.map((category, index) => (
          <CategoryCard
            key={category.id}
            name={category.name}
            copy={category.copy}
            image={category.image}
            index={index}
          />
        ))}
      </div>
    </section>
  );
}
