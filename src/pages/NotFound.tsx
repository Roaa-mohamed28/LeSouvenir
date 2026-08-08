import { Link } from "react-router";
import { Button } from "../components/ui/Button";

export function NotFound() {
  return (
    <section className="mx-auto grid min-h-[60vh] max-w-2xl place-items-center px-6 py-20 text-center">
      <div>
        <p className="text-sm font-bold uppercase tracking-[0.28em] text-[#C9184A]">404</p>
        <h1 className="mt-3 font-display text-5xl font-bold">This page drifted away.</h1>
        <p className="mt-4 leading-7 text-foreground/62">The route exists as a real fallback so customers can recover gracefully.</p>
        <Link to="/" className="mt-7 inline-flex"><Button>Return home</Button></Link>
      </div>
    </section>
  );
}
