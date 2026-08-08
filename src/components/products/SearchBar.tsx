import { useEffect, useState } from "react";
import { Search } from "lucide-react";
import { Button } from "../ui/Button";

export function SearchBar({ value, onChange }: { value: string; onChange: (value: string) => void }) {
  const [draft, setDraft] = useState(value);

  // Keep the draft in sync when the parent resets the query.
  useEffect(() => {
    setDraft(value);
  }, [value]);

  const submit = () => onChange(draft);

  return (
    <div className="flex w-full items-stretch gap-2">
      <label className="relative block min-w-0 flex-1">
        <span className="sr-only">Search products</span>
        <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-foreground/40" size={18} />
        <input
          value={draft}
          onChange={(event) => setDraft(event.target.value)}
          onKeyDown={(event) => {
            if (event.key === "Enter") {
              event.preventDefault();
              submit();
            }
          }}
          className="h-12 w-full rounded-md border border-border bg-white pl-10 pr-4 outline-none focus:border-[#C9184A] focus:ring-2 focus:ring-[#C9184A]/15"
          placeholder="Search by scent, product, or note"
        />
      </label>
      <Button type="button" onClick={submit} className="h-12 shrink-0 px-4 sm:px-5">
        <Search size={17} />
        <span>Search</span>
      </Button>
    </div>
  );
}
