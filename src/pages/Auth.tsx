import { useState, type FormEvent } from "react";
import { Field } from "../components/ui/Field";
import { Button } from "../components/ui/Button";

export function Auth({ mode }: { mode: "login" | "register" }) {
  const [message, setMessage] = useState("");

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setMessage(mode === "login" ? "Signed in for this demo session." : "Account created for this demo session.");
  }

  return (
    <section className="mx-auto max-w-md px-6 py-20">
      <form onSubmit={submit} className="grid gap-5 rounded-md border border-border bg-card p-6">
        <h1 className="font-display text-4xl font-bold">{mode === "login" ? "Login" : "Create account"}</h1>
        {mode === "register" && <Field label="Full name" />}
        <Field label="Email" type="email" required />
        <Field label="Password" type="password" required />
        <Button type="submit">{mode === "login" ? "Login" : "Register"}</Button>
        {message && <p className="text-sm font-semibold text-[#2F6F73]">{message}</p>}
      </form>
    </section>
  );
}
