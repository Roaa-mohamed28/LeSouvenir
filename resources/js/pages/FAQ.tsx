import { useMemo } from "react";
import { PageHero } from "../components/common/PageHero";
import { FAQAccordion } from "../components/faq/FAQAccordion";
import { useStore } from "../context/StoreContext";

export function FAQ() {
  const { faqs } = useStore();

  // Show only visible FAQs, ordered by the admin-managed display order.
  const visibleFaqs = useMemo(
    () =>
      [...faqs]
        .filter((item) => item.visible !== false)
        .sort((a, b) => (a.displayOrder ?? 0) - (b.displayOrder ?? 0)),
    [faqs],
  );

  return (
    <>
      <PageHero
        eyebrow="Help & Care Guides"
        title="Usage & Cleaning Guides"
        copy="Clear, step-by-step instructions in English and Arabic for enjoying and maintaining your Le Souvenir wax burners and melts."
        image="https://images.unsplash.com/photo-1603006905003-be475563bc59?w=1500&h=900&fit=crop&auto=format"
      />
      <section className="mx-auto max-w-4xl px-6 py-16 md:px-10">
        <div className="grid gap-6">
          {visibleFaqs.length === 0 ? (
            <div className="rounded-xl border border-border bg-card p-10 text-center text-foreground/60">
              No FAQ guides yet — check back soon.
            </div>
          ) : (
            visibleFaqs.map((item, index) => (
              <FAQAccordion key={item.id} item={item} defaultOpen={index === 0} />
            ))
          )}
        </div>
      </section>
    </>
  );
}
