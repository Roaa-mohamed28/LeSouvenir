import type { Customer, Order } from "../types";

/**
 * مقارنة خفيفة بين بيانات لوحة الأدمن (الطلبات + العملاء) — تُستخدم في الاستطلاع
 * الدوري: لا نحدّث الحالة إلا عندما يتغير شيء فعليًا، فتتجنب إعادة رسم غير ضرورية
 * وتحافظ على الـUX الحالي كما هو.
 */

const orderKey = (o: Order): string =>
  [o.dbId ?? o.id, o.status, o.total, o.customer, o.date].join("|");

const customerKey = (c: Customer): string =>
  [c.id, c.name, c.email, c.orders, c.spent].join("|");

/** هل تغيّرت بيانات الأدمن (طلبات/عملاء) بين آخر حالة والاستجابة الجديدة؟ */
export function adminDashboardDataChanged(
  prevOrders: Order[],
  prevCustomers: Customer[],
  nextOrders: Order[],
  nextCustomers: Customer[],
): boolean {
  if (nextOrders.length !== prevOrders.length || nextCustomers.length !== prevCustomers.length) {
    return true;
  }

  const prevOrderKeys = new Set(prevOrders.map(orderKey));
  if (nextOrders.some((order) => !prevOrderKeys.has(orderKey(order)))) {
    return true;
  }

  const prevCustomerKeys = new Set(prevCustomers.map(customerKey));
  return nextCustomers.some((customer) => !prevCustomerKeys.has(customerKey(customer)));
}

/**
 * معرّفات الطلبات التي وصلت حديثًا مقارنة بالقائمة السابقة (بالمعيّن الثابت dbId/id،
 * وليس بالتغييرات على طلب موجود) — تُستخدم لتمييز الصف الجديد في لوحة الأدمن.
 */
export function findArrivedOrderIds(prevOrders: Order[], nextOrders: Order[]): string[] {
  const prevKeys = new Set(prevOrders.map((order) => order.dbId ?? order.id));
  return nextOrders.filter((order) => !prevKeys.has(order.dbId ?? order.id)).map((order) => order.id);
}
