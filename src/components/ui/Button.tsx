import type { ButtonHTMLAttributes, ReactNode } from "react";

type ButtonVariant = "primary" | "secondary" | "ghost" | "outline" | "danger";
type ButtonSize = "sm" | "md" | "lg";

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  children: ReactNode;
  variant?: ButtonVariant;
  size?: ButtonSize;
}

const variants: Record<ButtonVariant, string> = {
  primary: "bg-[#C9184A] text-white hover:bg-[#A3143C] shadow-sm shadow-[#C9184A]/20",
  secondary: "bg-[#2F6F73] text-white hover:bg-[#25595C]",
  ghost: "bg-transparent text-foreground hover:bg-[#FFF0EC]",
  outline: "border border-[#C9184A]/30 bg-white/70 text-[#C9184A] hover:bg-[#FFF0EC]",
  danger: "bg-[#8F2D30] text-white hover:bg-[#742326]",
};

const sizes: Record<ButtonSize, string> = {
  sm: "min-h-8 px-3 text-xs",
  md: "min-h-10 px-4 py-2 text-sm",
  lg: "min-h-12 px-6 py-3 text-base font-bold",
};

export function Button({
  children,
  className = "",
  variant = "primary",
  size = "md",
  type = "button",
  ...props
}: ButtonProps) {
  return (
    <button
      type={type}
      className={`inline-flex items-center justify-center gap-2 rounded-md font-semibold transition duration-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C9184A] active:scale-[0.98] disabled:cursor-not-allowed disabled:active:scale-100 disabled:opacity-60 ${variants[variant]} ${sizes[size]} ${className}`}
      {...props}
    >
      {children}
    </button>
  );
}
