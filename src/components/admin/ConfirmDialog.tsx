import { AlertTriangle } from "lucide-react";
import { AdminModal } from "./AdminModal";
import { Button } from "../ui/Button";

export function ConfirmDialog({
  open,
  title = "Are you sure?",
  message,
  confirmLabel = "Delete",
  onConfirm,
  onCancel,
}: {
  open: boolean;
  title?: string;
  message: string;
  confirmLabel?: string;
  onConfirm: () => void;
  onCancel: () => void;
}) {
  return (
    <AdminModal open={open} onClose={onCancel} title={title}>
      <div className="flex items-start gap-4">
        <div className="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#FBEAEA] text-[#A43A3A]">
          <AlertTriangle size={20} />
        </div>
        <p className="pt-1.5 text-sm leading-6 text-foreground/75">{message}</p>
      </div>
      <div className="mt-6 flex justify-end gap-3">
        <Button variant="outline" onClick={onCancel}>
          Cancel
        </Button>
        <Button
          variant="danger"
          onClick={() => {
            onConfirm();
            onCancel();
          }}
        >
          {confirmLabel}
        </Button>
      </div>
    </AdminModal>
  );
}
