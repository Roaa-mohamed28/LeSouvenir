import { describe, expect, it } from "vitest";
import type { Customer, Order } from "../../types";
import { adminDashboardDataChanged, findArrivedOrderIds } from "../adminDashboardSync";

const order = (id: string, overrides: Partial<Order> = {}): Order => ({
  id,
  dbId: Number(id.replace("LS-", "")),
  customer: "roaa mohamed",
  date: "Aug 10, 2026",
  status: "Pending",
  total: 99.99,
  items: 1,
  ...overrides,
});

const customer = (id: string, overrides: Partial<Customer> = {}): Customer => ({
  id,
  name: "roaa mohamed",
  email: `c${id}@example.com`,
  orders: 2,
  spent: 182.98,
  ...overrides,
});

describe("adminDashboardDataChanged", () => {
  it("returns false when nothing changed", () => {
    const orders = [order("LS-1"), order("LS-2")];
    const customers = [customer("1"), customer("2")];
    expect(adminDashboardDataChanged(orders, customers, [...orders], [...customers])).toBe(false);
  });

  it("returns false for empty datasets", () => {
    expect(adminDashboardDataChanged([], [], [], [])).toBe(false);
  });

  it("detects a new order", () => {
    expect(
      adminDashboardDataChanged(
        [order("LS-1")],
        [],
        [order("LS-1"), order("LS-2", { customer: "new customer", total: 42.97 })],
        [],
      ),
    ).toBe(true);
  });

  it("detects an order status change", () => {
    expect(
      adminDashboardDataChanged([order("LS-1", { status: "Pending" })], [], [order("LS-1", { status: "Shipped" })], []),
    ).toBe(true);
  });

  it("detects an order total change", () => {
    expect(
      adminDashboardDataChanged([order("LS-1", { total: 99.99 })], [], [order("LS-1", { total: 101.5 })], []),
    ).toBe(true);
  });

  it("detects a new customer", () => {
    expect(
      adminDashboardDataChanged([], [customer("1")], [], [customer("1"), customer("2")]),
    ).toBe(true);
  });

  it("detects a customer spend change", () => {
    expect(
      adminDashboardDataChanged([], [customer("1", { spent: 100 })], [], [customer("1", { spent: 142.97 })]),
    ).toBe(true);
  });

  it("ignores element order — same data in different order is not a change", () => {
    const a = [order("LS-1"), order("LS-2")];
    const b = [order("LS-2"), order("LS-1")];
    expect(adminDashboardDataChanged(a, [], b, [])).toBe(false);
  });

  it("detects a changed customer name", () => {
    expect(
      adminDashboardDataChanged([], [customer("1", { name: "roaa" })], [], [customer("1", { name: "Roaa M." })]),
    ).toBe(true);
  });
});

describe("findArrivedOrderIds", () => {
  it("returns an empty list when nothing new arrived", () => {
    expect(findArrivedOrderIds([order("LS-1"), order("LS-2")], [order("LS-2"), order("LS-1")])).toEqual([]);
  });

  it("returns the id of a newly arrived order", () => {
    expect(
      findArrivedOrderIds([order("LS-1")], [order("LS-1"), order("LS-2", { customer: "new", total: 42.97 })]),
    ).toEqual(["LS-2"]);
  });

  it("returns every id when the previous list was empty", () => {
    expect(findArrivedOrderIds([], [order("LS-1"), order("LS-2")])).toEqual(["LS-1", "LS-2"]);
  });

  it("does not treat a status change as a new order", () => {
    expect(findArrivedOrderIds([order("LS-1", { status: "Pending" })], [order("LS-1", { status: "Shipped" })])).toEqual(
      [],
    );
  });
});
