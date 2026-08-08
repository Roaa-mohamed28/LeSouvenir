import { CalendarDays } from "lucide-react";
import { Link } from "react-router";
import { Button } from "../ui/Button";

export function FestivalBanner() {
  return (
    <section className="bg-[#1A0A0E] px-6 py-16 text-white md:px-10">
      <div className="mx-auto grid max-w-7xl items-center gap-8 md:grid-cols-[1.1fr_0.9fr]">
        <div>
          <p className="mb-4 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.24em] text-[#FF8FA3]">
            <CalendarDays size={16} /> Festival scheduling
          </p>
          <h2 className="font-display text-4xl font-bold md:text-5xl">Build hosting memories around scent.</h2>
          <p className="mt-4 max-w-xl leading-7 text-white/68">
            Ramadan, Eid, Mother's Day, Halloween, Christmas, and New Year drops are ready to browse, schedule, and manage from the admin dashboard.
          </p>
        </div>
        <div className="grid gap-3 rounded-md border border-white/12 bg-white/8 p-5">
          {["Ramadan & Eid", "Mother's Day", "Halloween", "Christmas", "New Year"].map((drop) => (
            <div key={drop} className="flex items-center justify-between rounded-md bg-white/8 px-4 py-3 text-sm font-semibold">
              <span>{drop}</span>
              <span className="text-[#FF8FA3]">Scheduled</span>
            </div>
          ))}
          <Link to="/festival-drops" className="mt-2"><Button className="w-full">View festival drops</Button></Link>
        </div>
      </div>
    </section>
  );
}
