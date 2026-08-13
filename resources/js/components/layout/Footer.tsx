import { Link } from "react-router";
import { SocialLinks } from "../common/SocialLinks";

const groups: { heading: string; items: { label: string; to: string }[] }[] = [
  {
    heading: "Shop",
    items: [
      { label: "Wax Melts", to: "/shop?category=Wax%20Melts" },
      { label: "Candles", to: "/shop?category=Candles" },
      { label: "Wax Burners", to: "/shop?category=Wax%20Burners" },
      { label: "Gift Sets", to: "/shop?category=Gift%20Sets" },
      { label: "Tealights", to: "/shop?category=Tealights" },
    ],
  },
  {
    heading: "Support",
    items: [
      { label: "Contact Us", to: "/contact" },
      { label: "Usage & Care FAQ", to: "/faq" },
      { label: "Checkout", to: "/checkout" },
      { label: "My Account", to: "/profile" },
    ],
  },
  {
    heading: "Studio",
    items: [
      { label: "Our Story", to: "/about" },
      { label: "Curated Collections", to: "/collections" },
    ],
  },
  {
    heading: "Policies",
    items: [
      { label: "Privacy Policy", to: "/privacy-policy" },
      { label: "Refund Policy", to: "/refund-policy" },
      { label: "Shipping Policy", to: "/shipping-policy" },
      { label: "Terms & Conditions", to: "/terms" },
    ],
  },
];

export function Footer() {
  return (
    <footer className="bg-[#1A0A0E] text-white">
      <div className="mx-auto grid max-w-7xl gap-10 px-6 py-14 sm:grid-cols-2 md:grid-cols-[1.4fr_1fr_1fr_1fr_1fr] md:px-10">
        <div className="sm:col-span-2 md:col-span-1">
          <h2 className="font-display text-3xl font-bold">Le Souvenir</h2>
          <p className="mt-4 max-w-sm text-sm leading-7 text-white/65 font-normal">
            Hand-poured candles, wax melts, ceramic burners, tealights, and gift rituals designed to make everyday moments memorable.
          </p>
          <div className="mt-6">
            <SocialLinks />
          </div>
        </div>
        {groups.map(({ heading, items }) => (
          <div key={heading}>
            <h3 className="mb-4 text-sm font-bold uppercase tracking-[0.22em] text-[#FF8FA3]">{heading}</h3>
            <ul className="grid gap-3 text-sm text-white/70">
              {items.map((item) => (
                <li key={item.label}>
                  <Link to={item.to} className="transition duration-200 hover:text-white">
                    {item.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
      <div className="border-t border-white/10 px-6 py-5 text-center text-xs text-white/45">
        &copy; 2026 Le Souvenir — Scented moments, made to be remembered.
      </div>
    </footer>
  );
}
