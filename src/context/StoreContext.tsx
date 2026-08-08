import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from "react";
import {
  customers as seedCustomers,
  collections as seedCollections,
  orders as seedOrders,
  products as seedProducts,
  reviews as seedReviews,
  seedCategoryCards,
  seedDiscounts,
  seedFaqs,
  seedNotes,
  seedScents,
  seedSettings,
} from "../data/catalog";
import type {
  CartItem,
  CategoryCardItem,
  Collection,
  Customer,
  Discount,
  FAQItem,
  Note,
  Order,
  OrderItemDetail,
  PaymentMethod,
  Product,
  Review,
  Scent,
  StoreSettings,
  UserAccount,
} from "../types";

interface PlaceOrderData {
  customer: string;
  email?: string;
  phone?: string;
  secondaryPhone?: string;
  governorate?: string;
  city?: string;
  district?: string;
  streetAddress?: string;
  total: number;
  discount?: number;
  discountCode?: string;
  notes?: string;
  items: number;
  paymentMethod?: PaymentMethod;
  paymentScreenshot?: string;
  orderedItems?: OrderItemDetail[];
}

interface StoreContextValue {
  products: Product[];
  collections: Collection[];
  orders: Order[];
  customers: Customer[];
  reviews: Review[];
  scents: Scent[];
  notes: Note[];
  discounts: Discount[];
  faqs: FAQItem[];
  categoryCards: CategoryCardItem[];
  settings: StoreSettings;
  cart: CartItem[];
  cartOpen: boolean;
  wishlist: number[];
  isAdmin: boolean;
  currentUser: UserAccount | null;
  authModalOpen: boolean;
  authModalMode: "login" | "register";
  cartTotal: number;
  addToCart: (product: Product, selectedScent?: string, quantity?: number) => void;
  updateCartQuantity: (productId: number, quantity: number, selectedScent?: string) => void;
  removeFromCart: (productId: number, selectedScent?: string) => void;
  clearCart: () => void;
  setCartOpen: (open: boolean) => void;
  toggleWishlist: (productId: number) => void;
  adminLogin: (email: string, password: string) => boolean;
  adminLogout: () => void;

  // Products
  addProduct: (product: Omit<Product, "id" | "slug">) => void;
  updateProduct: (product: Product) => void;
  deleteProduct: (id: number) => void;
  applyProductDiscount: (ids: number[], percent: number) => void;
  removeProductDiscount: (ids: number[]) => void;

  // Orders
  updateOrderStatus: (orderId: string, status: Order["status"]) => void;
  placeOrder: (data: PlaceOrderData) => string;

  // Collections
  addCollection: (collection: Omit<Collection, "id" | "slug">) => void;
  updateCollection: (collection: Collection) => void;
  deleteCollection: (id: string) => void;
  toggleCollectionVisibility: (id: string) => void;

  // Scents
  addScent: (scent: Omit<Scent, "id">) => void;
  updateScent: (scent: Scent) => void;
  deleteScent: (id: string) => void;

  // Notes
  addNote: (note: Omit<Note, "id" | "pinned" | "archived">) => void;
  updateNote: (note: Note) => void;
  deleteNote: (id: string) => void;
  toggleNotePin: (id: string) => void;
  toggleNoteArchive: (id: string) => void;

  // Reviews
  addReview: (data: { author: string; product: string; productId?: number; rating: number; body: string }) => void;
  updateReviewStatus: (id: string, status: Review["status"]) => void;
  deleteReview: (id: string) => void;

  // Discounts
  addDiscount: (discount: Omit<Discount, "id" | "usedCount">) => void;
  updateDiscount: (discount: Discount) => void;
  deleteDiscount: (id: string) => void;

  // FAQs
  addFaq: (faq: Omit<FAQItem, "id">) => void;
  updateFaq: (faq: FAQItem) => void;
  deleteFaq: (id: string) => void;
  moveFaq: (id: string, direction: "up" | "down") => void;

  // Category cards (admin-managed categories shown on the homepage)
  addCategoryCard: (data: Omit<CategoryCardItem, "id" | "slug">) => void;
  updateCategoryCard: (id: string, patch: Partial<CategoryCardItem>) => void;
  archiveCategoryCard: (id: string) => void;
  restoreCategoryCard: (id: string) => void;

  // Settings
  updateSettings: (patch: Partial<StoreSettings>) => void;

  // Customer Auth
  loginCustomer: (email: string, password: string) => boolean;
  registerCustomer: (details: { email: string; firstName: string; lastName: string; password?: string }) => void;
  logoutCustomer: () => void;
  openAuthModal: (mode?: "login" | "register") => void;
  closeAuthModal: () => void;
}

const StoreContext = createContext<StoreContextValue | null>(null);

function loadState<T>(key: string, fallback: T): T {
  try {
    const raw = localStorage.getItem(key);
    return raw ? (JSON.parse(raw) as T) : fallback;
  } catch {
    return fallback;
  }
}

function usePersistentState<T>(key: string, initial: T) {
  const [state, setState] = useState<T>(() => loadState(key, initial));
  useEffect(() => {
    try {
      localStorage.setItem(key, JSON.stringify(state));
    } catch {
      // Storage quota exceeded (e.g. large uploaded images) — keep state in memory.
    }
  }, [key, state]);
  return [state, setState] as const;
}

/**
 * Deep-merges persisted settings over the current seed so older localStorage
 * snapshots (missing newer fields like `vodafone` or `homepage.description`)
 * always get the latest defaults without wiping saved values.
 */
function normalizeSettings(parsed: Partial<StoreSettings>): StoreSettings {
  return {
    contact: { ...seedSettings.contact, ...(parsed.contact ?? {}) },
    delivery: {
      ...seedSettings.delivery,
      ...(parsed.delivery ?? {}),
      governorates: parsed.delivery?.governorates ?? seedSettings.delivery.governorates,
    },
    payment: { ...seedSettings.payment, ...(parsed.payment ?? {}) },
    homepage: { ...seedSettings.homepage, ...(parsed.homepage ?? {}) },
    policies: { ...seedSettings.policies, ...(parsed.policies ?? {}) },
  };
}

export function StoreProvider({ children }: { children: ReactNode }) {
  const [products, setProducts] = usePersistentState<Product[]>("ls_products", seedProducts);
  const [collections, setCollections] = usePersistentState<Collection[]>("ls_collections", seedCollections);
  const [orders, setOrders] = usePersistentState<Order[]>("ls_orders", seedOrders);
  const [customers, setCustomers] = usePersistentState<Customer[]>("ls_customers", seedCustomers);
  const [reviews, setReviews] = usePersistentState<Review[]>("ls_reviews", seedReviews);
  const [scents, setScents] = usePersistentState<Scent[]>("ls_scents", seedScents);
  const [notes, setNotes] = usePersistentState<Note[]>("ls_notes", seedNotes);
  const [discounts, setDiscounts] = usePersistentState<Discount[]>("ls_discounts", seedDiscounts);
  const [faqs, setFaqs] = usePersistentState<FAQItem[]>("ls_faqs", seedFaqs);
  const [categoryCards, setCategoryCards] = usePersistentState<CategoryCardItem[]>("ls_categoryCards", seedCategoryCards);
  // Settings are deep-merged so older snapshots still pick up newly added fields.
  const [settings, setSettings] = useState<StoreSettings>(() =>
    normalizeSettings(loadState<Partial<StoreSettings>>("ls_settings", seedSettings)),
  );
  useEffect(() => {
    try {
      localStorage.setItem("ls_settings", JSON.stringify(settings));
    } catch {
      // Storage quota exceeded — keep state in memory.
    }
  }, [settings]);
  const [cart, setCart] = usePersistentState<CartItem[]>("ls_cart", []);
  const [cartOpen, setCartOpen] = useState(false);
  const [wishlist, setWishlist] = usePersistentState<number[]>("ls_wishlist", []);
  const [isAdmin, setIsAdmin] = useState(() => sessionStorage.getItem("ls_admin") === "1");
  const [currentUser, setCurrentUser] = useState<UserAccount | null>(null);
  const [authModalOpen, setAuthModalOpen] = useState(false);
  const [authModalMode, setAuthModalMode] = useState<"login" | "register">("login");

  const addToCart = useCallback((product: Product, selectedScent?: string, quantity = 1) => {
    setCart((current) => {
      const existingIndex = current.findIndex(
        (item) => item.product.id === product.id && (item.selectedScent || "") === (selectedScent || ""),
      );
      if (existingIndex === -1) {
        return [...current, { product, selectedScent, quantity }];
      }
      return current.map((item, idx) =>
        idx === existingIndex ? { ...item, quantity: item.quantity + quantity } : item,
      );
    });
    setCartOpen(true);
  }, []);

  const updateCartQuantity = useCallback((productId: number, quantity: number, selectedScent?: string) => {
    setCart((current) => {
      if (quantity <= 0) {
        return current.filter(
          (item) => !(item.product.id === productId && (item.selectedScent || "") === (selectedScent || "")),
        );
      }
      return current.map((item) =>
        item.product.id === productId && (item.selectedScent || "") === (selectedScent || "")
          ? { ...item, quantity }
          : item,
      );
    });
  }, []);

  const removeFromCart = useCallback((productId: number, selectedScent?: string) => {
    setCart((current) =>
      current.filter(
        (item) => !(item.product.id === productId && (item.selectedScent || "") === (selectedScent || "")),
      ),
    );
  }, []);

  const clearCart = useCallback(() => setCart([]), []);

  const toggleWishlist = useCallback((productId: number) => {
    setWishlist((current) =>
      current.includes(productId) ? current.filter((id) => id !== productId) : [...current, productId],
    );
  }, []);

  const adminLogin = useCallback((email: string, password: string) => {
    const valid = email.trim().toLowerCase() === "admin@lesouvenir.com" && password === "lesouvenir2026";
    setIsAdmin(valid);
    if (valid) sessionStorage.setItem("ls_admin", "1");
    else sessionStorage.removeItem("ls_admin");
    return valid;
  }, []);

  const adminLogout = useCallback(() => {
    setIsAdmin(false);
    sessionStorage.removeItem("ls_admin");
  }, []);

  const addProduct = useCallback((product: Omit<Product, "id" | "slug">) => {
    const slug = product.name.toLowerCase().replace(/&/g, "and").replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "");
    setProducts((current) => [{ ...product, id: Date.now(), slug }, ...current]);
  }, []);

  const updateProduct = useCallback((product: Product) => {
    setProducts((current) => current.map((item) => (item.id === product.id ? product : item)));
  }, []);

  const deleteProduct = useCallback((id: number) => {
    setProducts((current) => current.filter((item) => item.id !== id));
  }, []);

  /**
   * Apply a percentage discount to selected products. The pre-discount price is
   * captured as `originalPrice` (the true base) so the discount can be updated
   * or removed later without losing the original value.
   */
  const applyProductDiscount = useCallback((ids: number[], percent: number) => {
    setProducts((current) =>
      current.map((product) => {
        if (!ids.includes(product.id)) return product;
        const base = product.originalPrice ?? product.price;
        const price = Math.round(base * ((100 - percent) / 100) * 100) / 100;
        return { ...product, originalPrice: base, price, discountPercent: percent };
      }),
    );
  }, []);

  /** Restore the original price and clear the discount for selected products. */
  const removeProductDiscount = useCallback((ids: number[]) => {
    setProducts((current) =>
      current.map((product) =>
        ids.includes(product.id)
          ? {
              ...product,
              price: product.originalPrice ?? product.price,
              originalPrice: undefined,
              discountPercent: undefined,
            }
          : product,
      ),
    );
  }, []);

  const updateOrderStatus = useCallback((orderId: string, status: Order["status"]) => {
    setOrders((current) => current.map((order) => (order.id === orderId ? { ...order, status } : order)));
  }, []);

  const placeOrder = useCallback((data: PlaceOrderData) => {
    const id = `LS-${Math.floor(1000 + Math.random() * 9000)}`;
    const date = new Date().toISOString().slice(0, 10);
    const newOrder: Order = { ...data, id, date, status: "Pending" };
    setOrders((current) => [newOrder, ...current]);

    if (data.discountCode) {
      setDiscounts((current) =>
        current.map((discount) =>
          discount.code.toLowerCase() === data.discountCode!.toLowerCase()
            ? { ...discount, usedCount: discount.usedCount + 1 }
            : discount,
        ),
      );
    }

    if (data.email) {
      setCustomers((current) => {
        const existing = current.find((c) => c.email.toLowerCase() === data.email!.toLowerCase());
        if (existing) {
          return current.map((c) =>
            c.id === existing.id
              ? {
                  ...c,
                  orders: c.orders + 1,
                  spent: c.spent + data.total,
                  phone: data.phone || c.phone,
                }
              : c,
          );
        }
        const name = data.customer || data.email!.split("@")[0];
        return [
          ...current,
          {
            id: `CUS-${String(current.length + 1).padStart(3, "0")}`,
            name,
            email: data.email!,
            phone: data.phone,
            orders: 1,
            spent: data.total,
          },
        ];
      });
    }

    return id;
  }, []);

  // Collections CRUD
  const addCollection = useCallback((col: Omit<Collection, "id" | "slug">) => {
    const slug = col.name.toLowerCase().replace(/&/g, "and").replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "");
    const newCol: Collection = {
      ...col,
      id: `col-${Date.now()}`,
      slug,
    };
    setCollections((current) => [...current, newCol]);
  }, []);

  const updateCollection = useCallback((col: Collection) => {
    setCollections((current) => current.map((item) => (item.id === col.id ? col : item)));
  }, []);

  const deleteCollection = useCallback((id: string) => {
    setCollections((current) => current.filter((item) => item.id !== id));
  }, []);

  const toggleCollectionVisibility = useCallback((id: string) => {
    setCollections((current) =>
      current.map((item) => (item.id === id ? { ...item, visible: !item.visible } : item)),
    );
  }, []);

  // Scents CRUD
  const addScent = useCallback((scent: Omit<Scent, "id">) => {
    const slug = scent.name.toLowerCase().replace(/&/g, "and").replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "");
    setScents((current) => [...current, { ...scent, id: `${slug}-${Date.now()}` }]);
  }, []);

  const updateScent = useCallback((scent: Scent) => {
    setScents((current) => current.map((item) => (item.id === scent.id ? scent : item)));
  }, []);

  const deleteScent = useCallback((id: string) => {
    setScents((current) => current.filter((item) => item.id !== id));
    setProducts((current) =>
      current.map((product) =>
        product.availableScents
          ? { ...product, availableScents: product.availableScents.filter((variant) => variant.id !== id) }
          : product,
      ),
    );
  }, []);

  // Notes CRUD
  const addNote = useCallback((note: Omit<Note, "id" | "pinned" | "archived">) => {
    setNotes((current) => [
      { ...note, id: `note-${Date.now()}`, pinned: false, archived: false },
      ...current,
    ]);
  }, []);

  const updateNote = useCallback((note: Note) => {
    setNotes((current) => current.map((item) => (item.id === note.id ? note : item)));
  }, []);

  const deleteNote = useCallback((id: string) => {
    setNotes((current) => current.filter((item) => item.id !== id));
  }, []);

  const toggleNotePin = useCallback((id: string) => {
    setNotes((current) => current.map((item) => (item.id === id ? { ...item, pinned: !item.pinned } : item)));
  }, []);

  const toggleNoteArchive = useCallback((id: string) => {
    setNotes((current) => current.map((item) => (item.id === id ? { ...item, archived: !item.archived } : item)));
  }, []);

  // Reviews CRUD
  const addReview = useCallback((data: { author: string; product: string; productId?: number; rating: number; body: string }) => {
    const date = new Date().toISOString().slice(0, 10);
    setReviews((current) => [
      { id: `REV-${Math.floor(100 + Math.random() * 900)}`, ...data, status: "Pending", date },
      ...current,
    ]);
  }, []);

  const updateReviewStatus = useCallback((id: string, status: Review["status"]) => {
    setReviews((current) => current.map((item) => (item.id === id ? { ...item, status } : item)));
  }, []);

  const deleteReview = useCallback((id: string) => {
    setReviews((current) => current.filter((item) => item.id !== id));
  }, []);

  // Discounts CRUD
  const addDiscount = useCallback((discount: Omit<Discount, "id" | "usedCount">) => {
    setDiscounts((current) => [
      { ...discount, id: `disc-${Date.now()}`, usedCount: 0 },
      ...current,
    ]);
  }, []);

  const updateDiscount = useCallback((discount: Discount) => {
    setDiscounts((current) => current.map((item) => (item.id === discount.id ? discount : item)));
  }, []);

  const deleteDiscount = useCallback((id: string) => {
    setDiscounts((current) => current.filter((item) => item.id !== id));
  }, []);

  /** Sort FAQs by display order and renumber them 1..N so ordering never has gaps or ties. */
  const renumberFaqs = (list: FAQItem[]): FAQItem[] =>
    [...list]
      .sort((a, b) => (a.displayOrder ?? 0) - (b.displayOrder ?? 0))
      .map((faq, index) => ({ ...faq, displayOrder: index + 1 }));

  // FAQ CRUD
  const addFaq = useCallback((faq: Omit<FAQItem, "id">) => {
    setFaqs((current) => {
      const maxOrder = current.reduce((max, item) => Math.max(max, item.displayOrder ?? 0), 0);
      const next = [...current, { ...faq, id: `faq-${Date.now()}`, displayOrder: faq.displayOrder ?? maxOrder + 1 }];
      return renumberFaqs(next);
    });
  }, []);

  const updateFaq = useCallback((faq: FAQItem) => {
    setFaqs((current) => renumberFaqs(current.map((item) => (item.id === faq.id ? faq : item))));
  }, []);

  const deleteFaq = useCallback((id: string) => {
    setFaqs((current) => renumberFaqs(current.filter((item) => item.id !== id)));
  }, []);

  const moveFaq = useCallback((id: string, direction: "up" | "down") => {
    setFaqs((current) => {
      const sorted = [...current].sort((a, b) => (a.displayOrder ?? 0) - (b.displayOrder ?? 0));
      const index = sorted.findIndex((item) => item.id === id);
      const target = direction === "up" ? index - 1 : index + 1;
      if (index === -1 || target < 0 || target >= sorted.length) return current;
      const item = sorted[index];
      const neighbor = sorted[target];
      return renumberFaqs(
        current.map((faq) => {
          if (faq.id === item.id) return { ...faq, displayOrder: neighbor.displayOrder ?? 0 };
          if (faq.id === neighbor.id) return { ...faq, displayOrder: item.displayOrder ?? 0 };
          return faq;
        }),
      );
    });
  }, []);

  // Category cards (homepage + shop chips)
  const addCategoryCard = useCallback((data: Omit<CategoryCardItem, "id" | "slug">) => {
    const slug = data.name.toLowerCase().replace(/&/g, "and").replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "");
    setCategoryCards((current) => [
      ...current,
      { ...data, id: `cat-${Date.now()}`, slug, archived: false },
    ]);
  }, []);

  /**
   * Update a category card. Renaming a category also renames the products in
   * that category so the new name shows everywhere on the storefront.
   */
  const updateCategoryCard = useCallback(
    (id: string, patch: Partial<CategoryCardItem>) => {
      const target = categoryCards.find((item) => item.id === id);
      if (target && patch.name && patch.name.trim() !== target.name) {
        const oldName = target.name;
        const newName = patch.name.trim();
        setProducts((current) =>
          current.map((product) =>
            product.category === oldName ? { ...product, category: newName as Product["category"] } : product,
          ),
        );
      }
      setCategoryCards((current) => current.map((item) => (item.id === id ? { ...item, ...patch } : item)));
    },
    [categoryCards],
  );

  const archiveCategoryCard = useCallback((id: string) => {
    setCategoryCards((current) => current.map((item) => (item.id === id ? { ...item, archived: true } : item)));
  }, []);

  const restoreCategoryCard = useCallback((id: string) => {
    setCategoryCards((current) => current.map((item) => (item.id === id ? { ...item, archived: false } : item)));
  }, []);

  // Settings
  const updateSettings = useCallback((patch: Partial<StoreSettings>) => {
    setSettings((current) => ({ ...current, ...patch }));
  }, []);

  // Customer Auth
  const loginCustomer = useCallback((email: string) => {
    // Simple demo login logic
    const mockUser: UserAccount = {
      id: `usr-${Date.now()}`,
      email: email.trim(),
      firstName: email.split("@")[0].split(".")[0] || "Customer",
      lastName: "User",
    };
    setCurrentUser(mockUser);
    setAuthModalOpen(false);
    return true;
  }, []);

  const registerCustomer = useCallback((details: { email: string; firstName: string; lastName: string }) => {
    const mockUser: UserAccount = {
      id: `usr-${Date.now()}`,
      email: details.email.trim(),
      firstName: details.firstName.trim(),
      lastName: details.lastName.trim(),
    };
    setCurrentUser(mockUser);
    setAuthModalOpen(false);
    // Registered users appear in the admin Customers list too.
    setCustomers((current) => {
      if (current.some((c) => c.email.toLowerCase() === mockUser.email.toLowerCase())) return current;
      return [
        ...current,
        {
          id: `CUS-${String(current.length + 1).padStart(3, "0")}`,
          name: `${mockUser.firstName} ${mockUser.lastName}`.trim(),
          email: mockUser.email,
          orders: 0,
          spent: 0,
        },
      ];
    });
  }, []);

  const logoutCustomer = useCallback(() => {
    setCurrentUser(null);
  }, []);

  const openAuthModal = useCallback((mode: "login" | "register" = "login") => {
    setAuthModalMode(mode);
    setAuthModalOpen(true);
  }, []);

  const closeAuthModal = useCallback(() => {
    setAuthModalOpen(false);
  }, []);

  const cartTotal = useMemo(
    () => cart.reduce((total, item) => total + item.product.price * item.quantity, 0),
    [cart],
  );

  const value = useMemo(
    () => ({
      products,
      collections,
      orders,
      customers,
      reviews,
      scents,
      notes,
      discounts,
      faqs,
      categoryCards,
      settings,
      cart,
      cartOpen,
      wishlist,
      isAdmin,
      currentUser,
      authModalOpen,
      authModalMode,
      cartTotal,
      addToCart,
      updateCartQuantity,
      removeFromCart,
      clearCart,
      setCartOpen,
      toggleWishlist,
      adminLogin,
      adminLogout,
      addProduct,
      updateProduct,
      deleteProduct,
      applyProductDiscount,
      removeProductDiscount,
      updateOrderStatus,
      placeOrder,
      addCollection,
      updateCollection,
      deleteCollection,
      toggleCollectionVisibility,
      addScent,
      updateScent,
      deleteScent,
      addNote,
      updateNote,
      deleteNote,
      toggleNotePin,
      toggleNoteArchive,
      addReview,
      updateReviewStatus,
      deleteReview,
      addDiscount,
      updateDiscount,
      deleteDiscount,
      addFaq,
      updateFaq,
      deleteFaq,
      moveFaq,
      addCategoryCard,
      updateCategoryCard,
      archiveCategoryCard,
      restoreCategoryCard,
      updateSettings,
      loginCustomer,
      registerCustomer,
      logoutCustomer,
      openAuthModal,
      closeAuthModal,
    }),
    [
      products,
      collections,
      orders,
      customers,
      reviews,
      scents,
      notes,
      discounts,
      faqs,
      categoryCards,
      settings,
      cart,
      cartOpen,
      wishlist,
      isAdmin,
      currentUser,
      authModalOpen,
      authModalMode,
      cartTotal,
      addToCart,
      updateCartQuantity,
      removeFromCart,
      clearCart,
      setCartOpen,
      toggleWishlist,
      adminLogin,
      adminLogout,
      addProduct,
      updateProduct,
      deleteProduct,
      applyProductDiscount,
      removeProductDiscount,
      updateOrderStatus,
      placeOrder,
      addCollection,
      updateCollection,
      deleteCollection,
      toggleCollectionVisibility,
      addScent,
      updateScent,
      deleteScent,
      addNote,
      updateNote,
      deleteNote,
      toggleNotePin,
      toggleNoteArchive,
      addReview,
      updateReviewStatus,
      deleteReview,
      addDiscount,
      updateDiscount,
      deleteDiscount,
      addFaq,
      updateFaq,
      deleteFaq,
      moveFaq,
      addCategoryCard,
      updateCategoryCard,
      archiveCategoryCard,
      restoreCategoryCard,
      updateSettings,
      loginCustomer,
      registerCustomer,
      logoutCustomer,
      openAuthModal,
      closeAuthModal,
    ],
  );

  return <StoreContext.Provider value={value}>{children}</StoreContext.Provider>;
}

export function useStore() {
  const context = useContext(StoreContext);
  if (!context) throw new Error("useStore must be used inside StoreProvider");
  return context;
}
