# Le Souvenir

An elegant, premium e-commerce experience for hand-poured home fragrance — wax melts, candles, ceramic burners, tealights, and curated gift sets — paired with a complete single-owner admin studio.

This is a **single full-stack Laravel 12 application**: a React + TypeScript + Vite storefront and admin dashboard (products, orders, customers, reviews, discounts, collections, categories, scents, FAQ, and settings) built into Laravel via `resources/js/`, with a **MySQL** database, Sanctum token authentication, and a security-first layered architecture (Database → Models → Repositories → Services → Controllers). The React app is served by Laravel itself and calls the API same-origin under `/api/v1` — there is no CORS and no separate frontend host.

---

## Project Overview

Le Souvenir is a boutique home-fragrance brand. The website is split into two experiences:

- **Storefront** — the customer-facing shop: an elegant hero, category browsing, product catalog with multi-image cards, product detail pages with scent selection, cart, wishlist, checkout with payment-screenshot verification, contact and FAQ pages, and more.
- **Admin Studio** — a clean, simple management panel built for a single store owner: manage products, orders, customers, reviews, discounts, collections, categories, scents, sticky notes, FAQ content, and store settings. Changes made in the admin appear instantly on the storefront.

> **Note:** The storefront and admin share one backend. All products, orders, customers, reviews, discounts, and settings live in the MySQL database and are served through the Laravel API — changes made in the admin are immediately visible to every visitor. The frontend never computes prices or totals; the server is the single source of truth.

---

## Main Features

### Storefront

- **Home** — animated hero with the Le Souvenir logo (headline and description editable from the admin), admin-managed category cards, featured products, collection previews, testimonials, and a customer reviews section.
- **Shop** — category chips (driven by admin-managed categories), a search bar with a visible Search button (Enter also works), sorting (Featured, price low→high, price high→low), and a responsive product grid with loading skeletons.
- **Product cards** — swipeable multi-image galleries with dots and arrows, wishlist toggle, out-of-stock state, discounted pricing with the original price struck through.
- **Product details** — thumbnail gallery, scent selection for wax melts, full notes (top/heart/base), usage and safety info, quantity, add-to-cart.
- **Cart & Wishlist** — slide-out cart drawer, cart page, wishlist page, quantities, remove items.
- **Checkout** — contact details, Egyptian governorate shipping calculator, discount codes, three payment methods (**Visa, InstaPay, Vodafone Cash**), and a required payment-screenshot upload for InstaPay/Vodafone Cash orders (JPG/JPEG/PNG, ≤ 2 MB).
- **Accounts** — real register/login (Sanctum tokens) and a profile page.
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
| **Laravel 12 (PHP 8.2+)** | Serves the SPA (Blade `@vite`) and the REST API from one app (routes → controllers → services → repositories → models) |
| **MySQL (InnoDB, utf8mb4)** | Relational database with FKs, unique/check constraints, indexes |
| **Laravel Sanctum** | Token-based authentication (Bearer tokens) |
| **Vitest** | Frontend unit tests (`resources/js/api/__tests__`) |
| **PHPUnit** | Backend tests (`tests/` — 159 tests) |

---

## Repository Layout

```
.
├── app/                       # Laravel app code (Controllers/Api, Services, Repositories, Models…)
├── bootstrap/                 # app.php (middleware aliases, exception mapping)
├── config/                    # app, auth, cors, database, sanctum, …
├── database/                  # migrations (25), seeders (10), factories
├── public/                    # index.php, logo.png, favicon, build/ (Vite output), storage/ (symlink)
├── resources/
│   ├── js/                    # React storefront + admin (main.tsx, App.tsx, api/, context/, pages/, …)
│   ├── css/                   # Tailwind entry + theme tokens + fonts
│   └── views/app.blade.php    # SPA shell (title/meta/root + @vite)
├── routes/                    # api.php (/api/v1, rate-limited) · web.php (SPA + fallback)
├── storage/                   # framework caches, product images, private payment proofs
├── tests/                     # Feature + unit tests (159)
├── artisan · composer.json · package.json · vite.config.js
```

Design decisions, the database schema, security reviews, and per-layer reports live in the root docs: `DATABASE_DESIGN.md`, `DATABASE_IMPLEMENTATION_REPORT.md`, `MODELS_SECURITY_REVIEW.md`, `REPOSITORIES_REPORT.md`, `SERVICES_REPORT.md`, `API_LAYER_REPORT.md`, `FRONTEND_INTEGRATION_REPORT.md`.

---

## Project Architecture

```
.
├── resources/views/app.blade.php  # SPA shell — title/meta/#root + @vite(['resources/js/main.tsx'])
├── resources/js/                  # React storefront + admin (served by Laravel)
│   ├── main.tsx                # React bootstrap + StoreProvider
│   ├── App.tsx                 # Root component
│   ├── routes/AppRoutes.tsx    # All routes (storefront + admin) + lazy loading
│   ├── context/StoreContext.tsx# Auth session, server data, cart/wishlist, admin CRUD
│   ├── api/                    # client.ts (same-origin /api/v1) · endpoints.ts · adapters.ts (+ tests)
│   ├── types/index.ts          # All shared TypeScript types
│   ├── data/catalog.ts         # Legacy static fallbacks (images/descriptions)
│   ├── hooks/useFilteredProducts.ts  # Search/sort/filter logic
│   ├── utils/format.ts         # Currency/date/slug/payment-label helpers
│   ├── components/             # layout, home, products, checkout, common, admin, ui, auth, faq
│   └── pages/                  # Storefront pages (Home, Shop, Checkout, Contact…) + pages/admin
├── resources/css/              # Tailwind v4 entry, theme tokens, fonts, global + print CSS
├── public/
│   ├── logo.png                # Le Souvenir logo (served at /logo.png)
│   └── build/                  # Compiled assets + Vite manifest (generated by npm run build)
├── package.json · vite.config.js  # Vite (laravel-vite-plugin + React + Tailwind)
├── tsconfig.json               # TypeScript configuration
└── routes/web.php              # Serves the SPA at / and deep links (fallback)
```

### Important folders

- **`resources/js/context/StoreContext.tsx`** — the heart of the frontend. Owns the auth session (restored via `/me` on load), cart, wishlist, and all server data (products, collections, categories, FAQs, settings, governorates, orders, reviews, admin CRUD). It calls the typed API layer in `resources/js/api/` — no business logic or price math lives here.
- **`resources/js/api/`** — `client.ts` (single same-origin fetch wrapper: Bearer token, unified 401/403/404/409/422/429/500 handling), `endpoints.ts` (typed functions per domain), `adapters.ts` (maps API responses to frontend types).
- **`resources/js/data/catalog.ts`** — legacy static demo catalog. Only used as image/description fallbacks; all real data comes from the API.
- **`resources/js/routes/AppRoutes.tsx`** — all routes with code-splitting (`React.lazy`), including graceful redirects for legacy category URLs.
- **`resources/css/`** — Tailwind v4 CSS entry, the Le Souvenir theme tokens, fonts, and the print stylesheet for invoices.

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
| Login / Register | `/login`, `/register` | Customer auth (Sanctum tokens) |
| Profile | `/profile` | Customer account page |
| Policies | `/privacy-policy`, `/refund-policy`, `/shipping-policy`, `/terms` | Editable legal pages |

---

## Admin Panel

Reachable under `/admin`. The session is protected by real authentication at `/admin/login` (see [Admin Login](#admin-login)). Pages:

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

**Laravel serves every path**: `routes/web.php` returns the SPA shell for `/` and for any non-API path (a constrained fallback keeps `/api/*`, `/storage/*`, and `/up` untouched), so deep links like `/shop`, `/products/rose-oud`, or `/admin` work out of the box — no static-host rewrites needed.

---

## State Management

Global state lives in **`StoreContext`** (React Context + hooks), provided once at the root in `resources/js/main.tsx`:

- **Server data** (products, collections, categories, FAQs, settings, governorates, orders, reviews, admin CRUD) is fetched from the Laravel API through the typed `src/api/` layer and cached in context.
- **Auth session**: the Bearer token is kept in `localStorage` for persistence across reloads; on load the app calls `/me` to restore the session (`sessionReady` gates protected routes until that completes). The role is always resolved server-side — never trusted from the client.
- **Local-only state**: the cart (guest carts before checkout) and wishlist fallbacks live in React state / `localStorage`; the wishlist syncs to the API when signed in.
- **Actions**: mutations call API endpoints through context callbacks (`addProduct`, `updateOrderStatus`, `placeOrder`, `addReview`, `updateSettings`, …) — the server is the source of truth, the UI reflects the response.
- **Discounts**: computed server-side from coupon rules; the storefront only displays what the API returns.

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
- **Product / collection / category images** — seeded products reference remote Unsplash URLs; images uploaded through the admin are stored on the server (secure private storage) and served through the API. No base64 is stored in the database.
- **Icons** — Lucide React components; the TikTok brand icon is an inline SVG.
- **Fonts** — loaded from Google Fonts in `src/styles/fonts.css`.

---

## Installation (from scratch)

Requirements: **Node.js 18+**, **PHP 8.2+**, **Composer**, and a **MySQL** server (e.g. XAMPP).

```bash
composer install
npm install
cp .env.example .env
```

Then edit `.env`: set `DB_DATABASE=lesouvenir` (and `DB_USERNAME`/`DB_PASSWORD` for your MySQL), and set your admin credentials:

```env
ADMIN_EMAIL=admin@lesouvenir.com
ADMIN_PASSWORD=your-strong-password
```

Generate the app key and create + seed the database:

```bash
php artisan key:generate
# create the database first, e.g. in phpMyAdmin/MySQL: CREATE DATABASE lesouvenir CHARACTER SET utf8mb4;
php artisan migrate --seed
php artisan storage:link   # for admin-uploaded product images
```

> The admin account (from `ADMIN_*` env vars) is created by the seeder. If the vars are empty, the seeder prints a random password once in the terminal.

## Development

Two terminals (one Laravel, one Vite for HMR):

```bash
# Terminal 1 — Laravel (serves the SPA + the API)
php artisan serve        # → http://localhost:8000

# Terminal 2 — Vite dev server (HMR)
npm run dev
```

Open **http://localhost:8000** — Laravel serves the SPA and the API on the same origin (no CORS, no `VITE_API_URL`). Vite's hot-file makes Blade load assets from the dev server automatically.

## Production Build

```bash
npm run build
```

Compiles the React app with `laravel-vite-plugin` into `public/build/` with a manifest; Blade's `@vite` then serves the hashed assets.

## Type Checking

```bash
npm run typecheck
```

Runs `tsc --noEmit` over `resources/js/`.

---

## Environment Variables

- **`.env`** — Laravel config: MySQL connection, `APP_KEY`, mail, and the seeded admin credentials (`ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD`). Never commit this file — only `.env.example` is committed.

No secrets are committed. `.env`, `node_modules/`, `vendor/`, `public/build`, and `public/storage` are gitignored.

---

## Admin Login

- URL: `/admin/login`
- Credentials: the `ADMIN_EMAIL` / `ADMIN_PASSWORD` set in `.env` (seeded by `php artisan migrate --seed`).

Authentication is real: Sanctum bearer tokens, `role` resolved server-side from `/me`, and every admin route protected by Laravel middleware + policies. The frontend never decides roles — the backend is the source of truth.

---

## Deployment

Deploy **one application** on any PHP 8.2+ host (or Docker/Forge-style setup):

1. `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build` (or build in CI and upload `public/build`).
2. Set production `.env` (MySQL, `APP_ENV=production`, `APP_DEBUG=false`), `php artisan migrate --force`, and `php artisan storage:link`.
3. Serve via nginx/Apache pointing the document root at `public/` — deep links are handled by Laravel's SPA fallback, no static-host rewrites and **no CORS configuration** (the SPA and API share one origin).
4. Pending for production: a real payment gateway + webhooks, email verification/password reset, and TLS.

---

## Git Workflow

```bash
# Clone
git clone https://github.com/Roaa-mohamed28/LeSouvenir.git
cd LeSouvenir

# Single app
composer install && cp .env.example .env
# set DB_* + ADMIN_* in .env, then:
php artisan key:generate && php artisan migrate --seed && php artisan serve

# Frontend assets
npm install && npm run dev   # HMR; the app is served by Laravel at http://localhost:8000

# Verify
npm run typecheck && npm test && npm run build
php artisan test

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

- **All data lives in MySQL** and is served through the Laravel API. The frontend sends only IDs/quantities/shipping data — the server computes subtotal, discount, shipping, and total inside a DB transaction with row locks.
- **Admin changes appear instantly** on the storefront because both read the same API.
- **Payment screenshots** (InstaPay / Vodafone Cash) are uploaded to private server storage; only the owner/admin can view them via a protected endpoint.
- **Product discounts** preserve the original price in the database; the discounted price is computed server-side.
- **Renaming a category** updates all products in that category (server-side), keeping the storefront consistent.
- **Scents** can be deactivated without unlinking them from existing products; inactive scents are hidden from newly created products.
- The app targets desktop, tablet, and mobile — pay attention to the mobile checkout bar and swipeable product galleries when testing.
- Run the full verification before shipping: `php artisan test` (159 tests) and `npm run typecheck && npm test && npm run build`.
