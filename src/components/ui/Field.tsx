import type { InputHTMLAttributes, TextareaHTMLAttributes } from "react";

interface FieldProps extends InputHTMLAttributes<HTMLInputElement> {
  label: string;
  error?: string;
}

export function Field({ label, error, className = "", ...props }: FieldProps) {
  return (
    <label className="grid gap-1.5 text-sm font-semibold text-foreground">
      <span>{label}</span>
      <input
        className={`min-h-11 rounded-md border bg-white px-3 text-sm font-normal outline-none transition focus:border-[#C9184A] focus:ring-2 focus:ring-[#C9184A]/15 ${
          error ? "border-red-500" : "border-border"
        } ${className}`}
        {...props}
      />
      {error && <span className="text-xs text-red-500 font-medium">{error}</span>}
    </label>
  );
}

interface TextAreaProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
  label: string;
  error?: string;
}

export function TextArea({ label, error, className = "", ...props }: TextAreaProps) {
  return (
    <label className="grid gap-1.5 text-sm font-semibold text-foreground">
      <span>{label}</span>
      <textarea
        className={`min-h-28 rounded-md border bg-white px-3 py-3 text-sm font-normal outline-none transition focus:border-[#C9184A] focus:ring-2 focus:ring-[#C9184A]/15 ${
          error ? "border-red-500" : "border-border"
        } ${className}`}
        {...props}
      />
      {error && <span className="text-xs text-red-500 font-medium">{error}</span>}
    </label>
  );
}
