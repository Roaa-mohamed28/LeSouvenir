import { motion } from "motion/react";
import { Sparkles, Heart, Flame } from "lucide-react";
import { PageHero } from "../components/common/PageHero";

export function About() {
  return (
    <>
      <PageHero
        eyebrow="Our Identity"
        title="Our Story"
        copy="Le Souvenir — Scented moments, made to be remembered."
        image="https://images.unsplash.com/photo-1602874801006-e26d2e2d3c23?w=1500&h=900&fit=crop&auto=format"
      />

      <section className="relative mx-auto max-w-4xl px-6 py-16 md:px-10 md:py-24">
        {/* Soft Decorative Accents */}
        <div className="absolute top-10 left-6 -z-10 h-64 w-64 rounded-full bg-[#FFF0EC] blur-3xl opacity-70" />
        <div className="absolute bottom-10 right-6 -z-10 h-64 w-64 rounded-full bg-[#FF8FA3]/15 blur-3xl opacity-60" />

        <motion.article
          initial={{ opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.6 }}
          className="rounded-3xl border border-border/80 bg-card/90 p-8 md:p-14 shadow-lg backdrop-blur-sm"
        >
          <div className="mx-auto mb-8 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#FFF0EC] text-[#C9184A]">
            <Sparkles size={28} />
          </div>

          <h2 className="text-center font-display text-3xl font-bold tracking-tight text-foreground md:text-4xl">
            Our Story
          </h2>

          <div className="mt-8 space-y-6 text-base leading-8 text-foreground/80 md:text-lg md:leading-9">
            <p className="font-display italic text-[#C9184A] text-center text-xl md:text-2xl font-semibold">
              At Le Souvenir, we believe that scent has the power to bring moments back to life.
            </p>

            <p>
              A familiar fragrance can remind you of a special place, a loved one, a celebration, or a moment you never want to forget. That’s why every Le Souvenir creation is designed to be more than just a beautiful scent — it’s a little memory waiting to be made.
            </p>

            <p>
              From beautifully scented wax melts and candles to charming wax burners, our products are thoughtfully created to fill your space with warmth, comfort, and a touch of magic. Whether you’re enjoying a quiet evening, creating a cozy atmosphere, or choosing a meaningful gift, we want every piece to make your moments feel a little more special.
            </p>

            <div className="my-10 rounded-2xl bg-[#FFF8F5] p-6 text-center border border-[#C9184A]/15">
              <p className="font-display text-lg font-bold text-foreground md:text-xl">
                Because the most beautiful memories are often made in the smallest moments.
              </p>
            </div>

            <p className="text-center font-display text-xl font-bold text-[#C9184A] tracking-wide">
              Le Souvenir — Scented moments, made to be remembered.
            </p>
          </div>
        </motion.article>

        {/* Brand Core Pillars */}
        <div className="mt-16 grid gap-6 sm:grid-cols-3">
          {[
            {
              icon: Flame,
              title: "Handcrafted Wax",
              desc: "100% natural soy wax blends hand-poured in small batches for clean, long-lasting aroma.",
            },
            {
              icon: Heart,
              title: "Made for Memories",
              desc: "Thoughtfully blended fragrance notes curated to evoke nostalgic places and comforting moments.",
            },
            {
              icon: Sparkles,
              title: "Cozy Elegance",
              desc: "Charming ceramic warmers and minimalist vessels that adorn your space with soft sophistication.",
            },
          ].map((pillar, i) => {
            const Icon = pillar.icon;
            return (
              <motion.div
                key={pillar.title}
                initial={{ opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                viewport={{ once: true }}
                transition={{ delay: i * 0.1 }}
                className="rounded-2xl border border-border bg-card p-6 text-center shadow-sm"
              >
                <div className="mx-auto mb-4 grid h-10 w-10 place-items-center rounded-xl bg-[#FFF0EC] text-[#C9184A]">
                  <Icon size={20} />
                </div>
                <h3 className="font-display font-bold text-foreground text-lg">{pillar.title}</h3>
                <p className="mt-2 text-xs text-foreground/65 leading-5">{pillar.desc}</p>
              </motion.div>
            );
          })}
        </div>
      </section>
    </>
  );
}
