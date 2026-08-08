import { Link } from "react-router";
import { PageHero } from "../components/common/PageHero";
import { useStore } from "../context/StoreContext";

const policyList = [
  { slug: "privacy-policy", label: "Privacy Policy" },
  { slug: "refund-policy", label: "Refund Policy" },
  { slug: "shipping-policy", label: "Shipping Policy" },
  { slug: "terms", label: "Terms & Conditions" },
];

export function PolicyPage({ policy }: { policy: "privacy" | "refund" | "shipping" | "terms" }) {
  const { settings } = useStore();
  const meta = policyList.find((item) => item.slug.endsWith(policy === "terms" ? "terms" : `${policy}-policy`));
  const content = settings.policies[policy];

  return (
    <>
      <PageHero
        eyebrow="Policies"
        title={meta?.label ?? "Policy"}
        copy={`The ${meta?.label ?? "policy"} for Le Souvenir — simple, transparent, and customer-first.`}
        image="https://images.unsplash.com/photo-1607344645866-009c7d92d265?w=1500&h=900&fit=crop&auto=format"
      />
      <section className="mx-auto max-w-3xl px-6 py-14 md:px-10">
        <div className="rounded-2xl border border-border bg-card p-6 shadow-sm md:p-10">
          <p className="whitespace-pre-line text-[15px] leading-8 text-foreground/75">{content}</p>
          <div className="mt-10 border-t border-border pt-6">
            <p className="text-sm font-semibold text-foreground/55">Other policies</p>
            <div className="mt-3 flex flex-wrap gap-2">
              {policyList.map((item) => (
                <Link
                  key={item.slug}
                  to={`/${item.slug}`}
                  className={`rounded-full px-4 py-2 text-xs font-bold transition ${
                    item.slug === meta?.slug
                      ? "bg-[#C9184A] text-white"
                      : "border border-border bg-white text-foreground/65 hover:border-[#C9184A]/35 hover:text-[#C9184A]"
                  }`}
                >
                  {item.label}
                </Link>
              ))}
            </div>
          </div>
        </div>
      </section>
    </>
  );
}
