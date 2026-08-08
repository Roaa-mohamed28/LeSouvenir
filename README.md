# Le Souvenir

An elegant, premium e-commerce experience for hand-poured home fragrance — wax melts, candles, ceramic burners, tealights, and curated gift sets — paired with a complete single-owner admin studio.

This is a production-ready React + TypeScript single-page application. It ships a polished, fully responsive storefront **and** a full admin dashboard (products, orders, customers, reviews, discounts, collections, categories, scents, notes, FAQ, and settings) in one codebase, with all state persisted in the browser via `localStorage`.

---

## Project Overview

Le Souvenir is a boutique home-fragrance brand. The website is split into two experiences:

- **Storefront** — the customer-facing shop: an elegant hero, category browsing, product catalog with multi-image cards, product detail pages with scent selection, cart, wishlist, checkout with payment-screenshot verification, contact and FAQ pages, and more.
- **Admin Studio** — a clean, simple management panel built for a single store owner: manage products, orders, customers, reviews, discounts, collections, categories, scents, sticky notes, FAQ content, and store settings. Changes made in the admin appear instantly on the storefront.

> **Note:** This project uses browser `localStorage` as its data layer (a seeded demo store). There is no external backend or database — everything the admin changes is saved in the visitor's browser and reflected immediately in the UI.

---

## Main Features

### Storefront

- **Home** — animated hero with the Le Souvenir logo (headline and description editable from the admin), admin-managed category cards, featured products, collection previews, testimonials, and a customer reviews section.
- **Shop** — category chips (driven by admin-managed categories), a search bar with a visible Search button (Enter also works), sorting (Featured, price low→high, price high→low), and a responsive product grid with loading skeletons.
- **Product cards** — swipeable multi-image galleries with dots and arrows, wishlist toggle, out-of-stock state, discounted pricing with the original price struck through.
- **Product details** — thumbnail gallery, scent selection for wax melts, full notes (top/heart/base), usage and safety info, quantity, add-to-cart.
- **Cart & Wishlist** — slide-out cart drawer, cart page, wishlist page, quantities, remove items.
- **Checkout** — contact details, Egyptian governorate shipping calculator, discount codes, three payment methods (**Visa, InstaPay, Vodafone Cash**), and a required payment-screenshot upload for InstaPay/Vodafone Cash orders (JPG/JPEG/PNG, ≤ 2 MB).
- **Accounts** — demo login/register and a profile page.
- **Content pages** — Contact (phone + social media cards), About, FAQ (admin-managed, bilingual Arabic/English), and editable policies (Privacy, Refund, Shipping, Terms).
- **Reviews** — customers can write reviews with a star rating; new reviews stay **Pending** until approved in the admin.

### Admin Studio (`/admin`)

- **Dashboard** — Total Revenue, Total Orders, Total Customers, Pending/Processing/Delivered orders, and the latest five orders.
- **Products** — table with image, name, collection, category, price, status; add/edit inside a modal with multi-image upload from the device; bulk-select products and apply a percentage discount (0–100%, live price preview, original price preserved); delete with confirmation.
- **Orders** — full order list with search, status management (Pending, Preparing, Shipped, Delivered, Cancelled), a details modal (customer, phones, governorate/city/neighborhood/street, items, scents, payment method, totals), a viewable payment screenshot, and a **printable A4 invoice**.
- **Customers** — name, email, phone, order count, total spent; bulk newsletter email modal.
- **Collections** — create/edit/delete collections, toggle visibility, assign products, and add products directly inside a collection.
- **Categories** — full category management: add, edit (name, description, image), archive/restore. Renaming a category updates every product in it, and the storefront category cards + shop chips always reflect admin data.
- **Scents** — manage the scent library (used for wax melts); deactivate scents without unlinking them from existing products.
- **Notes** — colorful sticky notes (yellow/pink/green/blue/purple) with pin, edit, archive, and delete.
- **Reviews** — moderation queue with Pending/Approved/Hidden statuses, approve/hide/delete actions.
- **FAQ** — create/edit/delete FAQ guides, reorder them, and toggle visibility; the storefront FAQ page renders the same data.
- **Discounts** — discount codes with percentage or fixed amount, expiry date, usage limit, minimum order, and scope (all products, selected products, or selected collections).
- **Settings** — contact details (phone, WhatsApp, Instagram, Facebook, TikTok), delivery (shipping cost, free-shipping threshold, per-governorate costs), payment method toggles (Visa, InstaPay, Vodafone Cash), homepage hero content (title + description — the hero image is always the Le Souvenir logo), and editable policies.

---

## Tech Stack

The technologies below are the actual dependencies of this project (see `package.json`):

| Technology | Purpose |
| --- | --- |
| **React 18** | UI library |
| **TypeScript 5.6** | Static typing |
| **Vite 6** | Build tool & dev server |
| **React Router 7** | Routing (storefront + admin) |
| **Tailwind CSS 4** | Utility-first styling (via `@tailwindcss/vite`) |
| **Lucide React** | Icon set |
| **Motion** (Framer Motion) | Page/section animations |
| **React Context API** | Global state management (`StoreContext`) |
| **localStorage / sessionStorage** | Persistence layer (demo backend) |

No backend framework, database, or CSS preprocessor is used beyond the above.

---

## Project Architecture

```
.
├── index.html                  # Vite entry HTML (title/meta)
├── package.json                # Scripts + dependencies
├── package-lock.json           # Locked dependency tree
├── vite.config.ts              # Vite + React + Tailwind plugins
├── tsconfig.json               # TypeScript configuration
├── postcss.config.mjs          # PostCSS (empty — Tailwind v4 manages itself)
├── pnpm-workspace.yaml         # Workspace metadata
├── public/
│   └── logo.png                # Le Souvenir logo (served at /logo.png)
├── src/
│   ├── main.tsx                # React bootstrap + StoreProvider
│   ├── App.tsx                 # Root component
│   ├── routes/AppRoutes.tsx    # All routes (storefront + admin) + lazy loading
│   ├── context/StoreContext.tsx# Global state, CRUD actions, persistence
│   ├── types/index.ts          # All shared TypeScript types
│   ├── data/catalog.ts         # Seed data (products, orders, customers, settings…)
│   ├── hooks/useFilteredProducts.ts  # Search/sort/filter logic
│   ├── utils/format.ts         # Currency/date/slug/payment-label helpers
│   ├── components/
│   │   ├── layout/             # Navbar, Footer, CartDrawer, admin layouts
│   │   ├── home/               # Hero, CategoryCards, FeaturedProducts, ReviewsSection…
│   │   ├── products/           # ProductCard, ProductGrid, SearchBar, ScentSelector…
│   │   ├── checkout/           # CheckoutForm, PaymentMethodSelector, AddressForm
│   │   ├── common/             # PageHero, CategoryCard, SocialMediaCards…
│   │   ├── admin/              # AdminModal, AdminTable, ProductEditor, Invoice…
│   │   ├── ui/                 # Button, Badge, Field, TextArea
│   │   ├── auth/               # AuthButtons, AuthModal
│   │   └── faq/                # FAQAccordion
│   ├── pages/                  # Storefront pages (Home, Shop, Checkout, Contact…)
│   └── pages/admin/            # Admin pages (Dashboard, Products, Orders…)
└── src/styles/                 # Tailwind entry, theme, fonts, global + print CSS
```

### Important folders

- **`src/context/StoreContext.tsx`** — the heart of the app. Exposes products, collections, orders, customers, reviews, scents, notes, discounts, FAQs, category cards, settings, cart, wishlist, and every CRUD action, all persisted to `localStorage` with a `usePersistentState` helper. Settings are deep-merged with defaults so older saved data always picks up new fields.
- **`src/data/catalog.ts`** — the seed store: 11 products, 4 collections, 5 categories, 4 orders, 4 customers, scents, FAQs, notes, discounts, and default settings.
- **`src/routes/AppRoutes.tsx`** — all routes with code-splitting (`React.lazy`), including graceful redirects for legacy category URLs.
- **`src/styles/`** — Tailwind v4 CSS entry, the Le Souvenir theme tokens, fonts, and the print stylesheet for invoices.

---

## Storefront

All customer-facing functionality:

| Page | Route | What it does |
| --- | --- | --- |
| Home | `/` | Hero (logo + admin-editable text), category cards, featured products, collections, testimonials, reviews |
| Shop | `/shop` | Category chips, search bar, sorting, responsive product grid with skeletons |
| Category links | `/shop?category=…` | Old `/categories/:slug` URLs redirect here with the filter pre-selected |
| Collections | `/collections`, `/collections/:slug` | Curated collection browsing |
| Product details | `/products/:slug` | Gallery, scent selection, notes, add to cart/wishlist |
| Cart | `/cart` | Full cart management |
| Wishlist | `/wishlist` | Saved items |
| Checkout | `/checkout` | Address, shipping, discounts, payment + screenshot upload |
| Contact | `/contact` | Phone + social media cards |
| About | `/about` | Brand story |
| FAQ | `/faq` | Admin-managed bilingual guides |
| Login / Register | `/login`, `/register` | Demo customer auth |
| Profile | `/profile` | Customer account page |
| Policies | `/privacy-policy`, `/refund-policy`, `/shipping-policy`, `/terms` | Editable legal pages |

---

## Admin Panel

Reachable under `/admin`. The session is protected by a demo login at `/admin/login` (see [Admin Demo](#admin-demo)). Pages:

| Page | Route | What it does |
| --- | --- | --- |
| Dashboard | `/admin` | Revenue/order/customer metrics + latest 5 orders |
| Products | `/admin/products` | Product CRUD, multi-image upload, bulk discounts |
| Orders | `/admin/orders` | Status management, details, payment screenshot, printable invoice |
| Customers | `/admin/customers` | Customer list + newsletter email modal |
| Collections | `/admin/collections` | Collection CRUD + in-collection product creation |
| Categories | `/admin/categories` | Category CRUD, archiving, card images |
| Scents | `/admin/scents` | Scent library, active/inactive |
| Notes | `/admin/notes` | Sticky notes with pin/archive/delete |
| Reviews | `/admin/reviews` | Review moderation (Pending/Approved/Hidden) |
| FAQ | `/admin/faq` | FAQ CRUD, reorder, visibility |
| Discounts | `/admin/discounts` | Discount codes & rules |
| Settings | `/admin/settings` | Contact, delivery, payment, homepage, policies |

---

## Routing

Routing is handled by **React Router 7** with lazy-loaded pages. The `AppRoutes` component defines:

- A **storefront shell** (`StorefrontLayout`) wrapping all customer pages (Navbar, Footer, CartDrawer).
- An **admin shell** (`AdminLayout`) that redirects to `/admin/login` when the admin session is not active.
- Legacy redirects: `/categories`, `/categories/:slug`, `/seasonal`, `/festival-drops`, and the old top-level category slugs (`/wax-melts`, `/candles`, …) all land on the shop with the right filter applied.

Client-side routing means any static host must be configured to fall back to `index.html` (SPA rewrites) for deep links to work.

---

## State Management

Global state lives in **`StoreContext`** (React Context + hooks), provided once at the root in `main.tsx`:

- **Persisted to `localStorage`** via a `usePersistentState` helper: products, collections, orders, customers, reviews, scents, notes, discounts, FAQs, category cards, settings, cart, and wishlist. Each slice has its own key (`ls_products`, `ls_orders`, …) and seeds from `src/data/catalog.ts` on first visit.
- **Session state**: `isAdmin` (stored in `sessionStorage`), the signed-in customer (`currentUser`), and modal open flags live in React state.
- **Actions**: all mutations go through context callbacks (`addProduct`, `updateOrderStatus`, `placeOrder`, `addReview`, `updateSettings`, …) so any component can read and write the same data.
- **Discounts**: applying a percentage discount stores `discountPercent` and preserves the original price (`originalPrice`), so discounts can be changed or removed later; the storefront shows the discounted price automatically.

Because there is no backend, all data lives in the browser. Clearing site data resets the store to the seeded demo.

---

## Styling and UI

- **Tailwind CSS v4** with the official Vite plugin — no `tailwind.config.js` required (theme tokens live in `src/styles/theme.css`).
- The design language is elegant, feminine, and minimal: warm neutrals (`#FFF8F5`, `#F7F4F1`), deep espresso (`#1A0A0E`), and a signature rose/crimson accent (`#C9184A`), with Playfair Display for display type and DM Sans for body text.
- Fully responsive: mobile-first layouts, touch-friendly tap targets, horizontally scrollable chip rows, swipeable product galleries, a mobile sticky checkout bar, and `overflow-x` guards.
- **Motion** powers entrance animations, hover micro-interactions, and modal transitions.
- Print styles in `src/styles/index.css` produce a clean **A4 invoice** (10 mm margins, modal pinned to the top of the paper, header hidden).

---

## Assets

- **`public/logo.png`** — the Le Souvenir logo, served statically at `/logo.png` and used in the homepage hero (transparent background preserved).
- **Product / collection / category images** — seed data uses remote Unsplash URLs; images uploaded through the admin (products, collections, categories, banner) are stored as base64 data URLs in `localStorage`.
- **Icons** — Lucide React components; the TikTok brand icon is an inline SVG.
- **Fonts** — loaded from Google Fonts in `src/styles/fonts.css`.

---

## Installation

Requirements: **Node.js 18+** and npm.

```bash
npm install
```

> A `package-lock.json` is committed, so `npm ci` can be used for fully reproducible installs.

## Development

```bash
npm run dev
```

Starts the Vite dev server (default: `http://localhost:5173`).

## Production Build

```bash
npm run build
```

Outputs the optimized, minified site to `dist/`.

## Type Checking

```bash
npm run typecheck
```

Runs `tsc --noEmit` over `src/`.

## Preview

```bash
npm run preview
```

Serves the production build from `dist/` locally so you can verify it before deploying.

---

## Environment Variables

**None.** The project has no environment variables and contains no real secrets. (Do not add real credentials to the codebase.)

---

## Admin Demo

The admin panel includes **demo credentials only** — they are hardcoded in the client for demonstration purposes and are **not** secure authentication:

- URL: `/admin/login`
- Email: `admin@lesouvenir.com`
- Password: `lesouvenir2026`

If you deploy this publicly, replace the demo auth with a real authentication/backend before production use.

---

## Deployment

1. `npm install && npm run build` — produces `dist/`.
2. Host `dist/` on any static host: **Netlify**, **Vercel**, **GitHub Pages**, **Cloudflare Pages**, or an nginx/Apache server.
3. Configure **SPA rewrites** so all paths fall back to `index.html` (e.g., Netlify `_redirects`: `/* /index.html 200`, or Vercel rewrites in `vercel.json`).
4. Because data lives in `localStorage`, each visitor starts from the seeded demo store — connect a real backend (API + database) if you need a shared, persistent catalog and orders.

---

## Git Workflow

```bash
# Clone
git clone https://github.com/Roaa-mohamed28/LeSouvenir.git
cd LeSouvenir

# Install
npm install

# Run
npm run dev

# Verify
npm run typecheck
npm run build

# Contribute
git checkout -b feature/my-change
# …make changes…
git add .
git commit -m "feat: describe your change"
git push origin feature/my-change
# Open a pull request on GitHub
```

---

## Important Notes

- **Data is stored in the browser** (`localStorage` / `sessionStorage`). Clearing site data resets everything to the seeded demo state. There is no server-side database in this project.
- **Admin changes appear instantly** on the storefront because both share the same state and seed data.
- **Product discounts** preserve the original price (`originalPrice`) so they can be changed or removed anytime; items already in a customer's cart keep the price at the time they were added.
- **Payment screenshots** (InstaPay / Vodafone Cash) are stored with the order as base64 and can be viewed from Admin → Orders → details. Keep uploads ≤ 2 MB to stay within browser storage limits.
- **Renaming a category** in Admin → Categories renames all products in that category, keeping the storefront consistent.
- **Scents** can be deactivated without unlinking them from existing products; inactive scents are hidden from newly created products.
- The app targets desktop, tablet, and mobile — pay attention to the mobile checkout bar and swipeable product galleries when testing.
