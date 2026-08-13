import type { ReactNode } from "react";

export function AdminTable({ children, minWidth = 720 }: { children: ReactNode; minWidth?: number }) {
  return (
    <section className="overflow-hidden rounded-lg border border-border bg-white shadow-sm">
      <div className="overflow-x-auto">
        <table className="w-full text-left text-sm" style={{ minWidth }}>
          {children}
        </table>
      </div>
    </section>
  );
}

export function AdminTHead({ children }: { children: ReactNode }) {
  return (
    <thead className="bg-[#FFF0EC] text-xs uppercase tracking-[0.16em] text-foreground/55">
      <tr className="border-b border-border">{children}</tr>
    </thead>
  );
}

export function AdminTh({ children, className = "" }: { children?: ReactNode; className?: string }) {
  return <th className={`p-4 text-left font-bold ${className}`}>{children}</th>;
}

export function AdminTd({ children, className = "", colSpan }: { children?: ReactNode; className?: string; colSpan?: number }) {
  return (
    <td className={`p-4 align-middle ${className}`} colSpan={colSpan}>
      {children}
    </td>
  );
}
