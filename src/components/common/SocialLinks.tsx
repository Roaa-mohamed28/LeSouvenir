import { Facebook, Instagram } from "lucide-react";
import { useStore } from "../../context/StoreContext";

interface SocialLinksProps {
  className?: string;
}

export function SocialLinks({ className = "flex gap-3" }: SocialLinksProps) {
  const { settings } = useStore();
  const contact = settings.contact;

  const instagramUrl = contact.instagram
    ? `https://www.instagram.com/${contact.instagram.replace(/^@/, "")}`
    : undefined;
  const facebookUrl = contact.facebook ? `https://www.facebook.com/${contact.facebook}` : undefined;
  const tiktokUrl = contact.tiktok ? `https://www.tiktok.com/@${contact.tiktok.replace(/^@/, "")}` : undefined;

  const linkClass =
    "grid h-10 w-10 place-items-center rounded-md bg-white/10 text-white hover:bg-[#C9184A] hover:scale-105 transition-all duration-300";

  return (
    <div className={className}>
      {instagramUrl && (
        <a href={instagramUrl} target="_blank" rel="noopener noreferrer" className={linkClass} aria-label="Instagram">
          <Instagram size={18} />
        </a>
      )}
      {facebookUrl && (
        <a href={facebookUrl} target="_blank" rel="noopener noreferrer" className={linkClass} aria-label="Facebook">
          <Facebook size={18} />
        </a>
      )}
      {tiktokUrl && (
        <a href={tiktokUrl} target="_blank" rel="noopener noreferrer" className={linkClass} aria-label="TikTok">
          <svg
            width={18}
            height={18}
            className="h-4.5 w-4.5 fill-current"
            viewBox="0 0 24 24"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 3 15.68 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.37a8.16 8.16 0 0 0 4.76 1.52v-3.4a4.85 4.85 0 0 1-.85-.8z" />
          </svg>
        </a>
      )}
    </div>
  );
}
