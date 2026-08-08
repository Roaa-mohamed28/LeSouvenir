import { Badge, type BadgeTone } from "../ui/Badge";
import type { OrderStatus, ReviewStatus } from "../../types";

const orderTones: Record<OrderStatus, BadgeTone> = {
  Pending: "gold",
  Preparing: "rose",
  Shipped: "blue",
  Delivered: "emerald",
  Cancelled: "red",
};

const reviewTones: Record<ReviewStatus, BadgeTone> = {
  Pending: "gold",
  Approved: "emerald",
  Hidden: "neutral",
};

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  return <Badge tone={orderTones[status]}>{status}</Badge>;
}

export function ReviewStatusBadge({ status }: { status: ReviewStatus }) {
  return <Badge tone={reviewTones[status]}>{status}</Badge>;
}

export const orderStatuses: OrderStatus[] = ["Pending", "Preparing", "Shipped", "Delivered", "Cancelled"];
