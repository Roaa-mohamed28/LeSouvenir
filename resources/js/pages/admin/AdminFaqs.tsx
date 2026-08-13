import { useMemo, useState, type FormEvent } from "react";
import { ChevronDown, ChevronUp, Edit2, Flame, HelpCircle, Plus, Sparkles, Trash2 } from "lucide-react";
import { AdminHeader } from "../../components/admin/AdminHeader";
import { AdminModal } from "../../components/admin/AdminModal";
import { AdminSearch } from "../../components/admin/AdminSearch";
import { AdminTable, AdminTd, AdminTh, AdminTHead } from "../../components/admin/AdminTable";
import { ConfirmDialog } from "../../components/admin/ConfirmDialog";
import { Badge } from "../../components/ui/Badge";
import { Button } from "../../components/ui/Button";
import { Field, TextArea } from "../../components/ui/Field";
import { useStore } from "../../context/StoreContext";
import type { FAQIcon, FAQItem } from "../../types";

const iconOptions: { value: FAQIcon; label: string; icon: typeof Flame }[] = [
  { value: "flame", label: "Flame", icon: Flame },
  { value: "sparkles", label: "Sparkles", icon: Sparkles },
  { value: "help", label: "Help", icon: HelpCircle },
];

function stepsFromText(text: string): string[] {
  return text.split("\n").map((line) => line.trim()).filter(Boolean);
}

export function AdminFaqs() {
  const { faqs, addFaq, updateFaq, deleteFaq, moveFaq } = useStore();
  const [query, setQuery] = useState("");
  const [editorOpen, setEditorOpen] = useState(false);
  const [editingFaq, setEditingFaq] = useState<FAQItem | null>(null);
  const [deleteTarget, setDeleteTarget] = useState<FAQItem | null>(null);

  const sorted = useMemo(
    () => [...faqs].sort((a, b) => (a.displayOrder ?? 0) - (b.displayOrder ?? 0)),
    [faqs],
  );

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return sorted;
    return sorted.filter((faq) =>
      [faq.titleEn, faq.titleAr, ...faq.stepsEn, ...faq.stepsAr].some((field) =>
        field.toLowerCase().includes(q),
      ),
    );
  }, [sorted, query]);

  const [form, setForm] = useState({
    titleEn: "",
    titleAr: "",
    stepsEn: "",
    stepsAr: "",
    icon: "flame" as FAQIcon,
    visible: true,
    displayOrder: 1,
  });
  const [error, setError] = useState("");

  const updateForm = (patch: Partial<typeof form>) => {
    setForm((prev) => ({ ...prev, ...patch }));
    setError("");
  };

  const openCreate = () => {
    setEditingFaq(null);
    setForm({
      titleEn: "",
      titleAr: "",
      stepsEn: "",
      stepsAr: "",
      icon: "flame",
      visible: true,
      displayOrder: sorted.length + 1,
    });
    setError("");
    setEditorOpen(true);
  };

  const openEdit = (faq: FAQItem) => {
    setEditingFaq(faq);
    setForm({
      titleEn: faq.titleEn,
      titleAr: faq.titleAr,
      stepsEn: faq.stepsEn.join("\n"),
      stepsAr: faq.stepsAr.join("\n"),
      icon: faq.icon ?? "flame",
      visible: faq.visible !== false,
      displayOrder: faq.displayOrder ?? 0,
    });
    setError("");
    setEditorOpen(true);
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();
    const stepsEn = stepsFromText(form.stepsEn);
    const stepsAr = stepsFromText(form.stepsAr);
    if (!form.titleEn.trim()) {
      setError("Please add a question (English).");
      return;
    }
    if (stepsEn.length === 0) {
      setError("Please add at least one answer step (English).");
      return;
    }
    const payload = {
      titleEn: form.titleEn.trim(),
      titleAr: form.titleAr.trim() || form.titleEn.trim(),
      stepsEn,
      stepsAr: stepsAr.length ? stepsAr : stepsEn,
      icon: form.icon,
      visible: form.visible,
      displayOrder: form.displayOrder,
    };
    if (editingFaq) {
      updateFaq({ ...editingFaq, ...payload });
    } else {
      addFaq(payload);
    }
    setEditorOpen(false);
  };

  return (
    <>
      <div className="flex flex-wrap items-center justify-between gap-4">
        <AdminHeader
          title="FAQ"
          copy="Manage the help & care guides shown on the website — add, edit, reorder, and hide guides whenever you like."
        />
        <Button onClick={openCreate} className="flex items-center gap-2">
          <Plus size={18} /> Add FAQ
        </Button>
      </div>

      <div className="mb-5">
        <AdminSearch value={query} onChange={setQuery} placeholder="Search FAQs..." />
      </div>

      <AdminTable minWidth={760}>
        <AdminTHead>
          <AdminTh>Order</AdminTh>
          <AdminTh>Question</AdminTh>
          <AdminTh>Arabic Title</AdminTh>
          <AdminTh>Status</AdminTh>
          <AdminTh className="text-right">Actions</AdminTh>
        </AdminTHead>
        <tbody className="divide-y divide-border">
          {filtered.map((faq, index) => (
            <tr key={faq.id} className="transition hover:bg-[#FFF8F5]/60">
              <AdminTd>
                <div className="flex items-center gap-1">
                  <span className="w-6 text-center font-bold text-foreground/60">{index + 1}</span>
                  <div className="flex flex-col">
                    <button
                      type="button"
                      onClick={() => moveFaq(faq.id, "up")}
                      disabled={index === 0}
                      className="grid h-6 w-6 place-items-center rounded text-foreground/55 transition hover:bg-[#FFF0EC] hover:text-[#C9184A] disabled:cursor-not-allowed disabled:opacity-30"
                      aria-label={`Move ${faq.titleEn} up`}
                    >
                      <ChevronUp size={14} />
                    </button>
                    <button
                      type="button"
                      onClick={() => moveFaq(faq.id, "down")}
                      disabled={index === filtered.length - 1}
                      className="grid h-6 w-6 place-items-center rounded text-foreground/55 transition hover:bg-[#FFF0EC] hover:text-[#C9184A] disabled:cursor-not-allowed disabled:opacity-30"
                      aria-label={`Move ${faq.titleEn} down`}
                    >
                      <ChevronDown size={14} />
                    </button>
                  </div>
                </div>
              </AdminTd>
              <AdminTd>
                <p className="font-bold text-foreground">{faq.titleEn}</p>
                <p className="max-w-xs truncate text-xs text-foreground/55">{faq.stepsEn[0]}</p>
              </AdminTd>
              <AdminTd className="font-semibold text-[#2F6F73]">{faq.titleAr}</AdminTd>
              <AdminTd>
                {faq.visible !== false ? <Badge tone="emerald">Visible</Badge> : <Badge tone="neutral">Hidden</Badge>}
              </AdminTd>
              <AdminTd>
                <div className="flex justify-end gap-2">
                  <button
                    type="button"
                    onClick={() => openEdit(faq)}
                    className="grid h-9 w-9 place-items-center rounded-lg border border-border bg-white text-foreground/65 transition hover:border-[#C9184A]/40 hover:bg-[#FFF0EC] hover:text-[#C9184A] active:scale-90"
                    aria-label={`Edit ${faq.titleEn}`}
                  >
                    <Edit2 size={15} />
                  </button>
                  <button
                    type="button"
                    onClick={() => setDeleteTarget(faq)}
                    className="grid h-9 w-9 place-items-center rounded-lg border border-border bg-white text-foreground/65 transition hover:border-red-200 hover:bg-red-50 hover:text-[#A43A3A] active:scale-90"
                    aria-label={`Delete ${faq.titleEn}`}
                  >
                    <Trash2 size={15} />
                  </button>
                </div>
              </AdminTd>
            </tr>
          ))}
          {filtered.length === 0 && (
            <tr>
              <AdminTd colSpan={5} className="py-12 text-center text-foreground/50">
                No FAQs match your search.
              </AdminTd>
            </tr>
          )}
        </tbody>
      </AdminTable>

      <AdminModal
        open={editorOpen}
        onClose={() => setEditorOpen(false)}
        title={editingFaq ? "Edit FAQ" : "Add FAQ"}
        subtitle="Question, answer steps (one per line), and display settings"
        wide
      >
        <form onSubmit={submit} className="grid gap-5">
          <div>
            <p className="mb-3 text-xs font-bold uppercase tracking-[0.18em] text-[#C9184A]">Question</p>
            <div className="grid gap-4 sm:grid-cols-2">
              <Field
                label="Question (English) *"
                placeholder="e.g. How to Use"
                value={form.titleEn}
                onChange={(event) => updateForm({ titleEn: event.target.value })}
              />
              <Field
                label="Question (Arabic)"
                placeholder="e.g. طريقة الاستخدام"
                value={form.titleAr}
                onChange={(event) => updateForm({ titleAr: event.target.value })}
              />
            </div>
          </div>

          <div>
            <p className="mb-3 text-xs font-bold uppercase tracking-[0.18em] text-[#C9184A]">Answer</p>
            <div className="grid gap-4 sm:grid-cols-2">
              <TextArea
                label="Answer Steps (English) * — one step per line"
                rows={6}
                placeholder={"Place one or two wax melts in the burner dish.\nLight an unscented tealight underneath."}
                value={form.stepsEn}
                onChange={(event) => updateForm({ stepsEn: event.target.value })}
              />
              <TextArea
                label="Answer Steps (Arabic) — one step per line"
                rows={6}
                placeholder={"ضعي قطعة أو قطعتين من الواكس في طبق المبخرة.\nضعي شمعة صغيرة غير معطّرة أسفل المبخرة."}
                value={form.stepsAr}
                onChange={(event) => updateForm({ stepsAr: event.target.value })}
              />
            </div>
          </div>

          <div>
            <p className="mb-3 text-xs font-bold uppercase tracking-[0.18em] text-[#C9184A]">Display</p>
            <div className="grid gap-4 sm:grid-cols-3">
              <div className="grid gap-1.5">
                <span className="text-sm font-semibold text-foreground">Icon</span>
                <div className="flex gap-2">
                  {iconOptions.map((option) => {
                    const Icon = option.icon;
                    const isActive = form.icon === option.value;
                    return (
                      <button
                        key={option.value}
                        type="button"
                        onClick={() => updateForm({ icon: option.value })}
                        aria-label={option.label}
                        className={`grid h-11 w-11 place-items-center rounded-md border transition active:scale-95 ${
                          isActive
                            ? "border-[#C9184A]/40 bg-[#FFF0EC] text-[#C9184A]"
                            : "border-border bg-white text-foreground/55 hover:border-[#C9184A]/30 hover:text-[#C9184A]"
                        }`}
                      >
                        <Icon size={18} />
                      </button>
                    );
                  })}
                </div>
              </div>
              <Field
                label="Display Order"
                type="number"
                min={1}
                value={form.displayOrder}
                onChange={(event) => updateForm({ displayOrder: Number(event.target.value) || 0 })}
              />
              <div className="flex items-end">
                <button
                  type="button"
                  onClick={() => updateForm({ visible: !form.visible })}
                  className={`flex w-full min-h-11 items-center justify-between rounded-md border px-3 text-sm font-bold transition ${
                    form.visible
                      ? "border-[#2E7D57]/40 bg-[#E3F2E9] text-[#2E7D57]"
                      : "border-border bg-white text-foreground/55"
                  }`}
                >
                  <span>{form.visible ? "Visible" : "Hidden"}</span>
                  <span className={`relative h-6 w-11 rounded-full transition ${form.visible ? "bg-[#2E7D57]" : "bg-[#E5DED9]"}`}>
                    <span
                      className={`absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all ${
                        form.visible ? "left-[22px]" : "left-0.5"
                      }`}
                    />
                  </span>
                </button>
              </div>
            </div>
            <p className="mt-2 text-xs text-foreground/50">
              Hidden FAQs are removed from the website but kept here for later. Orders are renumbered automatically.
            </p>
          </div>

          {error && (
            <p className="rounded-lg border border-[#A43A3A]/20 bg-[#FBEAEA] px-4 py-3 text-sm font-semibold text-[#A43A3A]">
              {error}
            </p>
          )}

          <div className="flex justify-end gap-3 border-t border-border pt-4">
            <Button type="button" variant="outline" onClick={() => setEditorOpen(false)}>
              Cancel
            </Button>
            <Button type="submit">{editingFaq ? "Save Changes" : "Add FAQ"}</Button>
          </div>
        </form>
      </AdminModal>

      <ConfirmDialog
        open={Boolean(deleteTarget)}
        title="Delete FAQ"
        message={`Are you sure you want to delete "${deleteTarget?.titleEn}"? This will remove it from the website and cannot be undone.`}
        confirmLabel="Delete FAQ"
        onConfirm={() => deleteTarget && deleteFaq(deleteTarget.id)}
        onCancel={() => setDeleteTarget(null)}
      />
    </>
  );
}
