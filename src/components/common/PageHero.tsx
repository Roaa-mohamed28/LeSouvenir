import { motion } from "motion/react";

export function PageHero({ eyebrow, title, copy, image }: { eyebrow: string; title: string; copy: string; image: string }) {
  return (
    <section className="relative overflow-hidden bg-[#F8EEDC]">
      <img src={image} alt="" className="absolute inset-0 h-full w-full object-cover opacity-25" />
      <div className="absolute inset-0 bg-gradient-to-r from-[#FFF8F5] via-[#FFF8F5]/85 to-[#FFF8F5]/40" />
      <motion.div
        initial={{ opacity: 0, y: 22 }}
        animate={{ opacity: 1, y: 0 }}
        className="relative mx-auto max-w-7xl px-6 py-20 md:px-10 md:py-28"
      >
        <p className="mb-4 text-xs font-bold uppercase tracking-[0.28em] text-[#C9184A]">{eyebrow}</p>
        <h1 className="font-display max-w-3xl text-4xl font-bold leading-tight md:text-6xl">{title}</h1>
        <p className="mt-5 max-w-2xl text-lg leading-8 text-foreground/65">{copy}</p>
      </motion.div>
    </section>
  );
}
