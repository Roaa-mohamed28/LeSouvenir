import { useState, type FormEvent } from "react";
import { useNavigate } from "react-router";
import { LockKeyhole } from "lucide-react";
import { useStore } from "../context/StoreContext";
import { Button } from "../components/ui/Button";
import { Field } from "../components/ui/Field";

export function AdminLogin() {
  const { adminLogin } = useStore();
  const navigate = useNavigate();
  const [form, setForm] = useState({ email: "admin@lesouvenir.com", password: "lesouvenir2026" });
  const [error, setError] = useState("");

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (adminLogin(form.email, form.password)) {
      navigate("/admin");
      return;
    }
    setError("Use admin@lesouvenir.com and lesouvenir2026 for the demo.");
  }

  return (
    <section className="grid min-h-screen place-items-center bg-[#FFF0EC] px-6">
      <form onSubmit={submit} className="grid w-full max-w-md gap-5 rounded-md border border-border bg-white p-7 shadow-xl">
        <div className="grid h-12 w-12 place-items-center rounded-md bg-[#FFF0EC] text-[#C9184A]"><LockKeyhole /></div>
        <div>
          <p className="text-xs font-bold uppercase tracking-[0.24em] text-[#C9184A]">Admin login</p>
          <h1 className="mt-2 font-display text-4xl font-bold">Studio control</h1>
        </div>
        <Field label="Email" type="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
        <Field label="Password" type="password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} />
        <Button type="submit">Enter dashboard</Button>
        {error && <p className="text-sm font-semibold text-[#8F2D30]">{error}</p>}
      </form>
    </section>
  );
}
