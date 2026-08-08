import { useMemo, useState, type FormEvent } from "react";
import { CheckCircle2, Mail, Send } from "lucide-react";
import { motion } from "motion/react";
import { AdminHeader } from "../../components/admin/AdminHeader";
import { AdminModal } from "../../components/admin/AdminModal";
import { AdminSearch } from "../../components/admin/AdminSearch";
import { AdminTable, AdminTd, AdminTh, AdminTHead } from "../../components/admin/AdminTable";
import { Button } from "../../components/ui/Button";
import { Field, TextArea } from "../../components/ui/Field";
import { useStore } from "../../context/StoreContext";
import { formatCurrency } from "../../utils/format";

export function AdminCustomers() {
  const { customers } = useStore();
  const [query, setQuery] = useState("");
  const [emailOpen, setEmailOpen] = useState(false);
  const [form, setForm] = useState({ subject: "", message: "" });
  const [sent, setSent] = useState(false);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return customers;
    return customers.filter((customer) =>
      [customer.name, customer.email, customer.phone ?? ""].some((field) => field.toLowerCase().includes(q)),
    );
  }, [customers, query]);

  const submit = (event: FormEvent) => {
    event.preventDefault();
    if (!form.subject.trim() || !form.message.trim()) return;
    setSent(true);
    setTimeout(() => {
      setEmailOpen(false);
      setSent(false);
      setForm({ subject: "", message: "" });
    }, 2200);
  };

  return (
    <>
      <div className="flex flex-wrap items-center justify-between gap-4">
        <AdminHeader
          title="Customers"
          copy="Everyone who shops with you — registered accounts and guest checkouts — in one list."
        />
        <Button onClick={() => setEmailOpen(true)} className="flex items-center gap-2">
          <Send size={17} /> Send Email
        </Button>
      </div>

      <div className="mb-5">
        <AdminSearch value={query} onChange={setQuery} placeholder="Search by name, email, or phone..." />
      </div>

      <AdminTable minWidth={680}>
        <AdminTHead>
          <AdminTh>Name</AdminTh>
          <AdminTh>Email</AdminTh>
          <AdminTh>Phone</AdminTh>
          <AdminTh>Orders Count</AdminTh>
          <AdminTh>Total Spent</AdminTh>
        </AdminTHead>
        <tbody className="divide-y divide-border">
          {filtered.map((customer) => (
            <tr key={customer.id} className="transition hover:bg-[#FFF8F5]/60">
              <AdminTd className="font-bold text-foreground">{customer.name}</AdminTd>
              <AdminTd className="text-foreground/70">{customer.email}</AdminTd>
              <AdminTd className="text-foreground/70">{customer.phone || "—"}</AdminTd>
              <AdminTd className="font-semibold">{customer.orders}</AdminTd>
              <AdminTd className="font-bold text-[#C9184A]">{formatCurrency(customer.spent)}</AdminTd>
            </tr>
          ))}
          {filtered.length === 0 && (
            <tr>
              <AdminTd colSpan={5} className="py-12 text-center text-foreground/50">No customers match your search.</AdminTd>
            </tr>
          )}
        </tbody>
      </AdminTable>

      <AdminModal
        open={emailOpen}
        onClose={() => setEmailOpen(false)}
        title="Send Email to Customers"
        subtitle={`Newsletter to all ${customers.length} customers`}
      >
        {sent ? (
          <div className="grid place-items-center py-10 text-center">
            <motion.div
              initial={{ scale: 0.8, opacity: 0 }}
              animate={{ scale: 1, opacity: 1 }}
              className="grid h-14 w-14 place-items-center rounded-full bg-[#E3F2E9] text-[#2E7D57]"
            >
              <CheckCircle2 size={28} />
            </motion.div>
            <p className="mt-4 font-display text-xl font-bold text-foreground">Email sent!</p>
            <p className="mt-1 text-sm text-foreground/60">Your announcement is on its way to all customers.</p>
          </div>
        ) : (
          <form onSubmit={submit} className="grid gap-4">
            <Field
              label="Subject"
              placeholder="e.g. New scents have arrived ✨"
              value={form.subject}
              onChange={(event) => setForm({ ...form, subject: event.target.value })}
              required
            />
            <TextArea
              label="Message"
              placeholder="Write your newsletter or announcement..."
              rows={6}
              value={form.message}
              onChange={(event) => setForm({ ...form, message: event.target.value })}
              required
            />
            <div className="flex items-center justify-between rounded-lg border border-border bg-[#FFF8F5] p-3 text-xs text-foreground/60">
              <span className="flex items-center gap-2">
                <Mail size={14} /> Recipients
              </span>
              <span className="font-bold text-foreground">{customers.length} customers</span>
            </div>
            <div className="flex justify-end gap-3 border-t border-border pt-4">
              <Button type="button" variant="outline" onClick={() => setEmailOpen(false)}>
                Cancel
              </Button>
              <Button type="submit">
                <Send size={15} /> Send to all
              </Button>
            </div>
          </form>
        )}
      </AdminModal>
    </>
  );
}
