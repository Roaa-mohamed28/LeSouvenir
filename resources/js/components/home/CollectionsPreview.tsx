import { ArrowRight } from "lucide-react";
import { Link } from "react-router";
import { motion } from "motion/react";
import { useStore } from "../../context/StoreContext";
import { SectionHeader } from "../common/SectionHeader";

export function CollectionsPreview() {
  const { collections } = useStore();
  const visibleCollections = collections.filter((c) => c.visible !== false);

  if (visibleCollections.length === 0) return null;

  return (
    <section className="mx-auto max-w-7xl px-6 py-20 md:px-10">
      <SectionHeader eyebrow="Curated Edits" title="Featured Collections" align="center">
        Curated fragrance collections built around hosting, gifting, and cozy rituals.
      </SectionHeader>
      <div className="grid gap-6 md:grid-cols-2">
        {visibleCollections.slice(0, 4).map((collection, index) => (
          <motion.article
            key={collection.id || collection.slug}
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true }}
            transition={{ delay: index * 0.08 }}
            className="group relative min-h-[340px] overflow-hidden rounded-xl shadow-md"
          >
            <img
              src={collection.image}
              alt={collection.name}
              className="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-[#1A0A0E]/88 via-[#1A0A0E]/30 to-transparent" />
            <div className="absolute inset-x-0 bottom-0 p-6 flex flex-col justify-end">
              <div>
                <span
                  className="inline-block rounded-md px-3 py-1 text-xs font-bold text-white shadow-sm"
                  style={{ backgroundColor: collection.accent || "#C9184A" }}
                >
                  {collection.type}
                </span>
              </div>
              <h3 className="mt-3 font-display text-3xl font-bold text-white group-hover:text-[#FF8FA3] transition">
                {collection.name}
              </h3>
              <p className="mt-2 max-w-md text-sm leading-6 text-white/75">{collection.description}</p>
              <Link
                to={`/collections/${collection.slug}`}
                className="mt-4 inline-flex items-center gap-2 text-sm font-bold text-white hover:text-[#FF8FA3] transition"
              >
                <span>Explore edit</span>
                <ArrowRight size={15} />
              </Link>
            </div>
          </motion.article>
        ))}
      </div>
    </section>
  );
}
