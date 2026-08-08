import { useEffect, useState } from "react";
import { Search, X } from "lucide-react";
import { Button } from "../ui/Button";

export function AdminSearch({
  value,
  onChange,
  placeholder = "Search...",
}: {
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
}) {
  const [draft, setDraft] = useState(value);

  // Keep the draft in sync when the parent resets or filters programmatically.
  useEffect(() => {
    setDraft(value);
  }, [value]);

  const submit = () => onChange(draft);

  return (
    <div className="flex w-full items-stretch gap-2 sm:max-w-md">
      <label className="relative block min-w-0 flex-1">
        <span className="sr-only">{placeholder}</span>
        <Search size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-foreground/40" />
        <input
          value={draft}
          onChange={(event) => setDraft(event.target.value)}
          onKeyDown={(event) => {
            if (event.key === "Enter") {
              event.preventDefault();
              submit();
            }
          }}
          placeholder={placeholder}
          className="h-11 w-full rounded-md border border-border bg-white pl-10 pr-9 text-sm outline-none transition focus:border-[#C9184A] focus:ring-2 focus:ring-[#C9184A]/15"
        />
        {draft && (
          <button
            type="button"
            onClick={() => {
              setDraft("");
              onChange("");
            }}
            aria-label="Clear search"
            className="absolute right-2.5 top-1/2 grid h-6 w-6 -translate-y-1/2 place-items-center rounded-full text-foreground/45 transition hover:bg-[#FFF0EC] hover:text-[#C9184A]"
          >
            <X size={14} />
          </button>
        )}
      </label>
      <Button type="button" onClick={submit} className="h-11 shrink-0 px-4">
        <Search size={16} className="sm:mr-1.5" />
        <span className="hidden sm:inline">Search</span>
      </Button>
    </div>
  );
}
