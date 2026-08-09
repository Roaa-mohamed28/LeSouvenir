import { describe, expect, it } from "vitest";
import {
  adaptCategoryCard,
  adaptCollection,
  adaptCoupon,
  adaptCustomer,
  adaptFaq,
  adaptGovernorate,
  adaptOrder,
  adaptProduct,
  adaptReview,
  adaptSettings,
  adaptUser,
} from "../adapters";
import type {
  ApiCategory,
  ApiCollection,
  ApiCoupon,
  ApiGovernorate,
  ApiOrder,
  ApiProduct,
  ApiReview,
  ApiSettings,
  ApiUser,
} from "../endpoints";

const baseProduct: ApiProduct = {
  id: 1,
  name: "Rose & Oud",
  slug: "rose-oud-wax-melt",
  subtitle: "Wax Melt Clamshell",
  description: "Fresh rose petals.",
  price: "8.99",
  original_price: null,
  discount_percent: null,
  rating: 4.9,
  reviews_count: 142,
  image: null,
  is_featured: true,
  stock_quantity: null,
  burn_time: "Up to 12 hours",
  ingredients: "Soy wax",
  how_to_use: "Melt it",
  safety: "Supervise",
  notes: { top: ["Rose"], heart: ["Oud"], base: ["Amber"] },
  category: { id: 1, name: "Wax Melts", slug: "wax-melts", copy: "", image: null, is_archived: false, display_order: 1 },
  images: [],
  scents: [
    { id: 10, name: "Vanilla", slug: "vanilla", description: "Warm vanilla", is_active: true, price_adjustment: "0.00", is_available: true },
  ],
  collections: [{ id: 3, name: "Ramadan & Eid", slug: "ramadan-eid" }],
};

describe("adaptProduct", () => {
  it("maps core fields and keeps prices numeric", () => {
    const product = adaptProduct(baseProduct);
    expect(product.id).toBe(1);
    expect(product.name).toBe("Rose & Oud");
    expect(product.category).toBe("Wax Melts");
    expect(product.price).toBe(8.99);
    expect(product.rating).toBe(4.9);
    expect(product.reviews).toBe(142);
    expect(product.inStock).toBe(true);
    expect(product.featured).toBe(true);
  });

  it("derives the Sale badge from discount and Best Seller from featured", () => {
    expect(adaptProduct({ ...baseProduct, discount_percent: "20.00" }).badge).toBe("Sale");
    expect(adaptProduct({ ...baseProduct, is_featured: true, discount_percent: null }).badge).toBe("Best Seller");
    expect(adaptProduct({ ...baseProduct, is_featured: false }).badge).toBeUndefined();
  });

  it("falls back to the catalog image by slug when the DB image is null", () => {
    const product = adaptProduct(baseProduct);
    expect(product.image).toContain("unsplash.com");
  });

  it("prefers the DB image when present", () => {
    const product = adaptProduct({ ...baseProduct, image: "/storage/products/rose.jpg" });
    expect(product.image).toBe("/storage/products/rose.jpg");
  });

  it("marks tracked-out-of-stock products unavailable", () => {
    expect(adaptProduct({ ...baseProduct, stock_quantity: 0 }).inStock).toBe(false);
  });

  it("maps scents to variants with slug ids and availability", () => {
    const product = adaptProduct(baseProduct);
    expect(product.availableScents).toHaveLength(1);
    expect(product.availableScents?.[0].id).toBe("vanilla");
    expect(product.availableScents?.[0].available).toBe(true);
  });
});

describe("adaptCollection / adaptCategoryCard / adaptFaq / adaptGovernorate", () => {
  const apiCollection: ApiCollection = {
    id: 4,
    name: "Gift Edit",
    slug: "gift-edit",
    type: "core",
    description: "Curated gifts",
    image: null,
    accent: "#C9184A",
    is_visible: true,
    display_order: 1,
    products: [{ id: 8, name: "Signature Ritual Set", slug: "signature-gift-set", price: "49.99", image: null }],
  };

  it("maps collections with uppercase type and product slugs", () => {
    const collection = adaptCollection(apiCollection);
    expect(collection.type).toBe("Core");
    expect(collection.productSlugs).toEqual(["signature-gift-set"]);
    expect(collection.image).toContain("unsplash.com"); // fallback من catalog
  });

  it("maps category cards with archived flag", () => {
    const apiCategory: ApiCategory = { id: 1, name: "Candles", slug: "candles", copy: "Soy candles", image: null, is_archived: false, display_order: 2 };
    const card = adaptCategoryCard(apiCategory);
    expect(card.id).toBe("1");
    expect(card.archived).toBe(false);
    expect(card.image).toContain("unsplash.com");
  });

  it("maps faqs", () => {
    const faq = adaptFaq({ id: 2, title_en: "How to Use", title_ar: "طريقة الاستخدام", steps_en: ["Step 1"], steps_ar: ["خطوة"], icon: "flame", display_order: 1, is_visible: true });
    expect(faq.titleEn).toBe("How to Use");
    expect(faq.visible).toBe(true);
  });

  it("maps governorates with combined display name and nameEn for checkout", () => {
    const gov = adaptGovernorate({ id: 1, name_en: "Cairo", name_ar: "القاهرة", shipping_cost: "40.00", is_active: true, sort_order: 1 });
    expect(gov.name).toBe("Cairo / القاهرة");
    expect(gov.nameEn).toBe("Cairo");
    expect(gov.cost).toBe(40);
  });
});

describe("adaptSettings", () => {
  it("merges governorates into delivery with defaults preserved", () => {
    const apiSettings: ApiSettings = {
      contact: { phone: "01012345678" },
      delivery: { defaultShippingCost: 65, freeShippingAbove: 500 },
      payment: { visa: true, instapay: false, vodafone: false },
      homepage: { heading: "Scent the Moment" },
      policies: { privacy: "text" },
    };
    const governorates: ApiGovernorate[] = [
      { id: 1, name_en: "Cairo", name_ar: "القاهرة", shipping_cost: "40.00", is_active: true, sort_order: 1 },
    ];

    const settings = adaptSettings(apiSettings, governorates);
    expect(settings.delivery.defaultShippingCost).toBe(65);
    expect(settings.delivery.freeShippingAbove).toBe(500);
    expect(settings.delivery.governorates).toHaveLength(1);
    expect(settings.delivery.governorates[0].nameEn).toBe("Cairo");
    // الافتراضيات تُكمل المفقود
    expect(settings.payment.vodafone).toBe(false);
  });
});

describe("adaptOrder / adaptReview / adaptCoupon / adaptCustomer / adaptUser", () => {
  const apiOrder: ApiOrder = {
    id: 5,
    order_number: "LS-0005",
    status: "pending",
    payment_method: "instapay",
    payment_status: "awaiting_proof",
    subtotal: "30.98",
    discount_amount: "0.00",
    shipping_cost: "40.00",
    total: "70.98",
    placed_at: "2026-08-09T10:00:00+00:00",
    customer_name: "Maya Hassan",
    customer_email: "maya@example.com",
    customer_phone: "01012345678",
    customer_secondary_phone: null,
    governorate_name: "Cairo",
    city: "Nasr City",
    district: "District 7",
    street_address: "12 Main St",
    notes: null,
    items: [
      { id: 1, product_id: 1, product_name: "Rose & Oud", scent_name: "Vanilla", unit_price: "8.99", quantity: 2, line_total: "17.98", image_path: null },
    ],
    payments: [{ id: 9, order_id: 5, method: "instapay", amount: "70.98", status: "awaiting_proof", proof_path: "proofs/abc.png" }],
  };

  it("maps orders from snapshots with status capitalization", () => {
    const order = adaptOrder(apiOrder);
    expect(order.id).toBe("LS-0005");
    expect(order.dbId).toBe(5);
    expect(order.status).toBe("Pending");
    expect(order.total).toBe(70.98);
    expect(order.items).toBe(2);
    expect(order.orderedItems?.[0].productName).toBe("Rose & Oud");
    expect(order.orderedItems?.[0].selectedScent).toBe("Vanilla");
    expect(order.paymentId).toBe(9);
  });

  it("defaults review status to approved when the field is absent (public endpoint)", () => {
    const apiReview: ApiReview = { id: 1, product_id: 1, product_name: "Rose & Oud", author_name: "Maya H.", rating: 5, body: "Love it", created_at: "2026-08-01T00:00:00+00:00" };
    expect(adaptReview(apiReview).status).toBe("Approved");
  });

  it("maps coupons with admin-only scopes", () => {
    const apiCoupon: ApiCoupon = {
      id: 2,
      code: "WELCOME10",
      type: "percentage",
      value: "10.00",
      expires_at: "2026-12-31",
      usage_limit: 200,
      used_count: 43,
      min_order: null,
      applies_to: "products",
      product_ids: [1, 2],
      collection_ids: [],
      is_active: true,
    };
    const discount = adaptCoupon(apiCoupon);
    expect(discount.code).toBe("WELCOME10");
    expect(discount.usedCount).toBe(43);
    expect(discount.productIds).toEqual([1, 2]);
    expect(discount.active).toBe(true);
  });

  it("maps customers with order stats and users without leaking roles", () => {
    const apiUser: ApiUser = { id: 3, name: "Maya Hassan", email: "maya@example.com", phone: "01012345678", role: "customer", orders_count: 8, total_spent: 318.4 };
    const customer = adaptCustomer(apiUser);
    expect(customer.orders).toBe(8);
    expect(customer.spent).toBe(318.4);

    const account = adaptUser(apiUser);
    expect(account.firstName).toBe("Maya");
    expect(account.lastName).toBe("Hassan");
    // لا يُكشف الدور في حساب العميل (يُقرأ من /me خادميًا)
    expect((account as unknown as Record<string, unknown>).role).toBeUndefined();
  });
});
