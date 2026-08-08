import { Star } from "lucide-react";
import { motion } from "motion/react";
import { useStore } from "../../context/StoreContext";
import { SectionHeader } from "../common/SectionHeader";
import { formatDate } from "../../utils/format";

export function Testimonials() {
  const { reviews } = useStore();
  const approved = reviews.filter((review) => review.status === "Approved").slice(0, 6);

  if (approved.length === 0) return null;

  return (
    <section className="mx-auto max-w-7xl px-6 py-20 md:px-10">
      <SectionHeader eyebrow="Reviews" title="Loved in real homes" align="center" />
      <div className="grid gap-5 md:grid-cols-3">
        {approved.map((review, index) => (
          <motion.article
            key={review.id}
            initial={{ opacity: 0, y: 18 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true, margin: "-40px" }}
            transition={{ delay: index * 0.08 }}
            className="rounded-md border border-border bg-card p-6 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-md"
          >
            <div className="mb-4 flex gap-1 text-[#C59B6D]">
              {Array.from({ length: review.rating }).map((_, starIndex) => (
                <Star key={starIndex} size={16} className="fill-current" />
              ))}
            </div>
            <p className="leading-7 text-foreground/72">"{review.body}"</p>
            <p className="mt-5 font-bold text-[#2F6F73]">{review.author}</p>
            <p className="text-xs text-foreground/45">{formatDate(review.date)}</p>
          </motion.article>
        ))}
      </div>
    </section>
  );
}
