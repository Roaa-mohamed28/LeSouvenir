import { useMemo, useState } from "react";
import { Eye, EyeOff, Star, Trash2 } from "lucide-react";
import { AdminHeader } from "../../components/admin/AdminHeader";
import { AdminSearch } from "../../components/admin/AdminSearch";
import { AdminTable, AdminTd, AdminTh, AdminTHead } from "../../components/admin/AdminTable";
import { ConfirmDialog } from "../../components/admin/ConfirmDialog";
import { ReviewStatusBadge } from "../../components/admin/StatusBadge";
import { useStore } from "../../context/StoreContext";
import type { Review } from "../../types";
import { formatDate } from "../../utils/format";

export function AdminReviews() {
  const { reviews, updateReviewStatus, deleteReview } = useStore();
  const [query, setQuery] = useState("");
  const [deleteTarget, setDeleteTarget] = useState<Review | null>(null);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return reviews;
    return reviews.filter((review) =>
      [review.author, review.product, review.body].some((field) => field.toLowerCase().includes(q)),
    );
  }, [reviews, query]);

  return (
    <>
      <AdminHeader
        title="Reviews"
        copy="Moderate customer reviews — nothing appears publicly until you approve it."
      />
      <div className="mb-5">
        <AdminSearch value={query} onChange={setQuery} placeholder="Search reviews..." />
      </div>

      <AdminTable minWidth={860}>
        <AdminTHead>
          <AdminTh>Customer</AdminTh>
          <AdminTh>Product</AdminTh>
          <AdminTh>Rating</AdminTh>
          <AdminTh>Review</AdminTh>
          <AdminTh>Date</AdminTh>
          <AdminTh>Status</AdminTh>
          <AdminTh className="text-right">Actions</AdminTh>
        </AdminTHead>
        <tbody className="divide-y divide-border">
          {filtered.map((review) => (
            <tr key={review.id} className="transition hover:bg-[#FFF8F5]/60">
              <AdminTd className="font-semibold">{review.author}</AdminTd>
              <AdminTd className="text-foreground/70">{review.product}</AdminTd>
              <AdminTd>
                <span className="flex items-center gap-1 text-sm font-bold text-[#C59B6D]">
                  <Star size={14} className="fill-current" /> {review.rating}.0
                </span>
              </AdminTd>
              <AdminTd className="max-w-xs text-foreground/70">"{review.body}"</AdminTd>
              <AdminTd className="text-foreground/60">{formatDate(review.date)}</AdminTd>
              <AdminTd><ReviewStatusBadge status={review.status} /></AdminTd>
              <AdminTd>
                <div className="flex justify-end gap-2">
                  {review.status !== "Approved" && (
                    <button
                      type="button"
                      onClick={() => updateReviewStatus(review.id, "Approved")}
                      className="grid h-9 w-9 place-items-center rounded-lg border border-border bg-white text-foreground/65 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-[#2E7D57] active:scale-90"
                      title="Approve"
                      aria-label={`Approve review by ${review.author}`}
                    >
                      <Eye size={15} />
                    </button>
                  )}
                  {review.status !== "Hidden" && (
                    <button
                      type="button"
                      onClick={() => updateReviewStatus(review.id, "Hidden")}
                      className="grid h-9 w-9 place-items-center rounded-lg border border-border bg-white text-foreground/65 transition hover:border-[#C9184A]/30 hover:bg-[#FFF0EC] hover:text-[#C9184A] active:scale-90"
                      title="Hide"
                      aria-label={`Hide review by ${review.author}`}
                    >
                      <EyeOff size={15} />
                    </button>
                  )}
                  <button
                    type="button"
                    onClick={() => setDeleteTarget(review)}
                    className="grid h-9 w-9 place-items-center rounded-lg border border-border bg-white text-foreground/65 transition hover:border-red-200 hover:bg-red-50 hover:text-[#A43A3A] active:scale-90"
                    title="Delete"
                    aria-label={`Delete review by ${review.author}`}
                  >
                    <Trash2 size={15} />
                  </button>
                </div>
              </AdminTd>
            </tr>
          ))}
          {filtered.length === 0 && (
            <tr>
              <AdminTd colSpan={7} className="py-12 text-center text-foreground/50">No reviews match your search.</AdminTd>
            </tr>
          )}
        </tbody>
      </AdminTable>

      <ConfirmDialog
        open={Boolean(deleteTarget)}
        title="Delete Review"
        message={`Delete the review by "${deleteTarget?.author}" on ${deleteTarget?.product}? This cannot be undone.`}
        confirmLabel="Delete Review"
        onConfirm={() => deleteTarget && deleteReview(deleteTarget.id)}
        onCancel={() => setDeleteTarget(null)}
      />
    </>
  );
}
