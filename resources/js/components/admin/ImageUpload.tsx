import { useRef } from "react";
import { ImagePlus, X } from "lucide-react";

export function ImageUpload({
  value,
  onChange,
  label = "Product Image",
}: {
  value: string;
  onChange: (dataUrl: string) => void;
  label?: string;
}) {
  const inputRef = useRef<HTMLInputElement>(null);

  const handleFile = (file: File | undefined) => {
    if (!file) return;
    if (!file.type.startsWith("image/")) return;
    const reader = new FileReader();
    reader.onload = () => onChange(String(reader.result || ""));
    reader.readAsDataURL(file);
  };

  return (
    <div className="grid gap-2">
      <span className="text-sm font-semibold text-foreground">{label}</span>
      <input
        ref={inputRef}
        type="file"
        accept="image/*"
        className="hidden"
        onChange={(event) => handleFile(event.target.files?.[0])}
      />
      {value ? (
        <div className="group relative aspect-[4/5] w-32 overflow-hidden rounded-lg border border-border bg-[#FFF0EC]">
          <img src={value} alt="Product preview" className="h-full w-full object-cover" />
          <div className="absolute inset-0 flex items-center justify-center gap-2 bg-[#1A0A0E]/55 opacity-0 transition group-hover:opacity-100">
            <button
              type="button"
              onClick={() => inputRef.current?.click()}
              className="rounded-md bg-white px-3 py-1.5 text-xs font-bold text-[#1A0A0E] transition hover:bg-[#FFF0EC]"
            >
              Change
            </button>
            <button
              type="button"
              onClick={() => onChange("")}
              aria-label="Remove image"
              className="grid h-8 w-8 place-items-center rounded-md bg-white text-[#A43A3A] transition hover:bg-red-50"
            >
              <X size={16} />
            </button>
          </div>
        </div>
      ) : (
        <button
          type="button"
          onClick={() => inputRef.current?.click()}
          className="grid aspect-[4/5] w-32 place-items-center rounded-lg border-2 border-dashed border-[#C9184A]/25 bg-[#FFF8F5] text-center text-[#C9184A] transition hover:border-[#C9184A]/50 hover:bg-[#FFF0EC]/60 active:scale-95"
        >
          <span className="grid gap-1.5 px-2">
            <ImagePlus size={22} className="mx-auto" />
            <span className="text-[11px] font-bold leading-tight">Upload from device</span>
          </span>
        </button>
      )}
      <p className="text-xs text-foreground/50">Choose a photo from your computer or phone.</p>
    </div>
  );
}
