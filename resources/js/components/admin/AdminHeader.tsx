export function AdminHeader({ title, copy }: { title: string; copy: string }) {
  return (
    <div className="mb-6">
      <p className="text-xs font-bold uppercase tracking-[0.24em] text-[#C9184A]">Admin</p>
      <h1 className="mt-2 font-display text-4xl font-bold">{title}</h1>
      <p className="mt-2 max-w-2xl leading-7 text-foreground/62">{copy}</p>
    </div>
  );
}
