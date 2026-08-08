import { ArrowRight } from "lucide-react";
import { Link } from "react-router";
import { motion } from "motion/react";
import { useStore } from "../../context/StoreContext";
import { Button } from "../ui/Button";

const DEFAULT_HEADING = "Scent the Moment";
const DEFAULT_DESCRIPTION =
  "Handcrafted wax melts, candles, burners, tealights, and gift rituals designed to make your home feel personal, warm, and remembered.";

export function Hero() {
  const { settings } = useStore();
  const heading = settings.homepage.heading?.trim() || DEFAULT_HEADING;
  const description = settings.homepage.description?.trim() || DEFAULT_DESCRIPTION;
  const isDefaultHeading = heading === DEFAULT_HEADING;

  return (
    <section className="relative overflow-hidden bg-gradient-to-br from-[#FFF0EC] via-[#FFF8F5] to-[#FDE7EC]">
      {/* Soft decorative glow behind the logo (desktop only) */}
      <div className="pointer-events-none absolute right-[-8%] top-1/2 hidden h-[30rem] w-[30rem] -translate-y-1/2 rounded-full bg-[#C9184A]/10 blur-3xl md:block" />

      <div className="relative mx-auto flex min-h-[82vh] max-w-7xl flex-col-reverse items-center justify-center gap-10 px-6 py-16 md:flex-row md:justify-between md:px-10">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          animate={{ opacity: 1, y: 0 }}
          className="max-w-2xl text-center md:text-left"
        >
          <h1 className="font-display text-5xl font-bold leading-[1.04] md:text-7xl">
            {isDefaultHeading ? (
              <>
                Scent the <span className="italic text-[#C9184A]">Moment</span>
              </>
            ) : (
              heading
            )}
          </h1>
          <p className="mx-auto mt-6 max-w-lg text-lg leading-8 text-foreground/75 font-normal md:mx-0">
            {description}
          </p>
          <div className="mt-8 flex flex-wrap justify-center gap-3 md:justify-start">
            <Link to="/shop">
              <Button size="lg">
                Shop now <ArrowRight size={17} />
              </Button>
            </Link>
            <Link to="/collections">
              <Button variant="outline" size="lg">
                Explore collections
              </Button>
            </Link>
          </div>
        </motion.div>

        {/* Le Souvenir logo — replaces the old hero photo, transparent background preserved */}
        <motion.img
          initial={{ opacity: 0, scale: 0.94 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.7 }}
          src="/logo.png"
          alt="Le Souvenir logo"
          className="h-44 w-auto object-contain drop-shadow-[0_18px_35px_rgba(201,24,74,0.18)] sm:h-56 md:h-[24rem] md:max-h-[52vh]"
        />
      </div>
    </section>
  );
}
