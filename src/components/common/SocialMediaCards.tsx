import { ArrowUpRight, Facebook, Instagram, MessageCircle } from "lucide-react";
import { useStore } from "../../context/StoreContext";

function TikTokIcon({ size = 22 }: { size?: number }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" className="fill-current" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 3 15.68 6.34 6.34 0 0 0 9.34 22a6.34 6.34 0 0 0 6.34-6.34V9.37a8.16 8.16 0 0 0 4.76 1.52v-3.4a4.85 4.85 0 0 1-.85-.8z" />
    </svg>
  );
}

export function SocialMediaCards() {
  const { settings } = useStore();
  const contact = settings.contact;

  const platforms = [
    {
      name: "Instagram",
      handle: contact.instagram ? `@${contact.instagram.replace(/^@/, "")}` : "",
      url: contact.instagram
        ? `https://www.instagram.com/${contact.instagram.replace(/^@/, "")}`
        : "",
      icon: <Instagram size={22} />,
      iconClass: "bg-gradient-to-tr from-[#F58529] via-[#DD2A7B] to-[#8134AF] text-white",
    },
    {
      name: "Facebook",
      handle: contact.facebook ? `facebook.com/${contact.facebook}` : "",
      url: contact.facebook ? `https://www.facebook.com/${contact.facebook}` : "",
      icon: <Facebook size={22} />,
      iconClass: "bg-[#1877F2] text-white",
    },
    {
      name: "TikTok",
      handle: contact.tiktok ? `@${contact.tiktok.replace(/^@/, "")}` : "",
      url: contact.tiktok ? `https://www.tiktok.com/@${contact.tiktok.replace(/^@/, "")}` : "",
      icon: <TikTokIcon />,
      iconClass: "bg-[#111111] text-white",
    },
    {
      name: "WhatsApp",
      handle: contact.whatsapp ? contact.whatsapp : "",
      url: contact.whatsapp ? `https://wa.me/${contact.whatsapp.replace(/[^0-9]/g, "")}` : "",
      icon: <MessageCircle size={22} />,
      iconClass: "bg-[#25D366] text-white",
    },
  ].filter((platform) => Boolean(platform.url));

  if (platforms.length === 0) return null;

  return (
    <div className="grid grid-cols-1 gap-5">
      {platforms.map((platform) => (
        <a
          key={platform.name}
          href={platform.url}
          target="_blank"
          rel="noopener noreferrer"
          className="group flex w-full min-w-0 items-center gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#C9184A]/35 hover:shadow-md active:scale-[0.99]"
        >
          <span
            className={`grid h-14 w-14 shrink-0 place-items-center rounded-2xl shadow-sm transition-transform duration-300 group-hover:scale-105 ${platform.iconClass}`}
          >
            {platform.icon}
          </span>
          <span className="min-w-0 flex-1">
            <span className="block font-display text-xl font-bold text-foreground">{platform.name}</span>
            <span className="block truncate text-sm text-foreground/60">{platform.handle}</span>
          </span>
          <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#FFF0EC] text-[#C9184A] transition-all duration-300 group-hover:bg-[#C9184A] group-hover:text-white">
            <ArrowUpRight size={20} />
          </span>
        </a>
      ))}
    </div>
  );
}
