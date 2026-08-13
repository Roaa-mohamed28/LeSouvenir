import { Phone, Sparkles } from "lucide-react";
import { PageHero } from "../components/common/PageHero";
import { SocialMediaCards } from "../components/common/SocialMediaCards";
import { useStore } from "../context/StoreContext";

export function Contact() {
  const { settings } = useStore();
  const contact = settings.contact;

  return (
    <>
      <PageHero
        eyebrow="Contact"
        title="We are here for scent questions"
        copy="Ask about products, gifting, wholesale, or order support — and follow along for drops and behind-the-scenes."
        image="https://images.unsplash.com/photo-1515377905703-c4788e51af15?w=1500&h=900&fit=crop&auto=format"
      />
      <section className="mx-auto max-w-3xl px-6 py-14 md:px-10">
        {/* Contact details — kept minimal, no sidebar */}
        <div className="text-center">
          <h2 className="font-display text-3xl font-bold text-foreground">Contact details</h2>
          <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-foreground/60">
            Reach us directly and we'll get back to you within one business day.
          </p>
          {contact.phone && (
            <a
              href={`tel:${contact.phone}`}
              className="mt-5 inline-flex items-center gap-2 rounded-full border border-border bg-card px-6 py-3 text-sm font-bold text-foreground transition duration-300 hover:-translate-y-0.5 hover:border-[#C9184A]/35 hover:text-[#C9184A] hover:shadow-md active:scale-[0.98]"
            >
              <Phone size={16} className="text-[#C9184A]" />
              {contact.phone}
            </a>
          )}
          <p className="mt-5 flex items-center justify-center gap-2 text-sm font-semibold text-foreground/60">
            <Sparkles size={15} className="text-[#C9184A]" />
            Hand-poured in small batches, with love.
          </p>
        </div>

        {/* Social media — centered, full-width stacked cards */}
        <div className="mt-12 text-center">
          <h2 className="font-display text-3xl font-bold text-foreground">Follow Le Souvenir</h2>
          <p className="mx-auto mt-2 max-w-md text-sm leading-6 text-foreground/60">
            New drops, care tips, and scent rituals — join us on your favorite platform.
          </p>
          <div className="mx-auto mt-8 max-w-xl text-left">
            <SocialMediaCards />
          </div>
        </div>
      </section>
    </>
  );
}
