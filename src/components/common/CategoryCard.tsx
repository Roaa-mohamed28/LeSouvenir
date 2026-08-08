import { ArrowRight } from "lucide-react";
import { Link } from "react-router";
import { motion } from "motion/react";

interface CategoryCardProps {
  name: string;
  copy: string;
  image: string;
  index?: number;
}

export function CategoryCard({ name, copy, image, index = 0 }: CategoryCardProps) {
  return (
    <motion.article
      initial={{ opacity: 0, y: 22 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      transition={{ delay: index * 0.08, duration: 0.5 }}
      className="group relative min-h-[380px] sm:min-h-[420px] overflow-hidden rounded-lg bg-[#1A0A0E] shadow-md transition-all duration-300 hover:shadow-xl"
    >
      <img
        src={image}
        alt={name}
        className="absolute inset-0 h-full w-full object-cover transition duration-700 ease-out group-hover:scale-108"
      />
      <div className="absolute inset-0 bg-gradient-to-t from-[#1A0A0E]/90 via-[#1A0A0E]/35 to-transparent transition duration-500 group-hover:from-[#1A0A0E]/95" />
      <div className="absolute inset-x-0 bottom-0 p-6 flex flex-col justify-end">
        <h3 className="font-display text-3xl font-bold text-white tracking-wide transition duration-300 group-hover:text-[#FF8FA3]">
          {name}
        </h3>
        <p className="mt-2 text-sm leading-6 text-white/75 font-normal max-w-xs">{copy}</p>
        <Link
          to={`/shop?category=${encodeURIComponent(name)}`}
          className="mt-5 inline-flex items-center gap-2 text-sm font-bold text-white hover:text-[#FF8FA3] transition group-hover:translate-x-1"
        >
          <span>Shop category</span>
          <ArrowRight size={15} />
        </Link>
      </div>
    </motion.article>
  );
}
