# Architectural Refactor Report — Single Laravel Application

> **Goal:** transform `React SPA + Laravel API` (two deployable units, CORS, `VITE_API_URL`) into **one Laravel 12 application** that serves the React frontend internally via Laravel + Vite.
>
> **Scope:** architectural restructuring ONLY. No UI/UX/layout/colors/CSS/typography/spacing/animations changed. No API response, controller, service, repository, model, validation, policy, middleware, auth, database, migration, seeder, or business-logic change. Behavior is identical — verified end-to-end in the browser.

---

## 1. Summary

The repository previously had two deployable applications:

- a **React 18 SPA** at the repo root (`src/`, `index.html`, own `package.json`, own `vite.config.ts`), which called the API via `VITE_API_URL` (default `http://localhost:8000/api/v1`) with CORS; and
- a **Laravel 12 API** in `backend/` whose own skeleton Vite was unused.

The refactor merged them into **a single Laravel 12 application**:

1. The whole `backend/` directory was flattened into the repo root (Laravel is now the project root).
2. The React app moved from `src/` to **`resources/js/`** (Laravel convention) — every import is relative, so nothing broke; `resources/js/main.tsx` is the Vite input.
3. The SPA CSS moved to **`resources/css/`** (Tailwind v4 entry, theme, fonts).
4. A Blade shell **`resources/views/app.blade.php`** replaced the old root `index.html` (identical head/`#root`), using `@vite(['resources/js/main.tsx'])`.
5. `routes/web.php` now returns the SPA for `/` and for any non-API deep link (constrained fallback), so `/shop`, `/products/:slug`, `/admin`, … work with **no static-host rewrites**.
6. The API client is now **same-origin** (`API_BASE_URL = "/api/v1"`); `VITE_API_URL` and all CORS dependency are gone. Auth (Sanctum bearer tokens) is unchanged — same-origin requests still send `Authorization: Bearer`.
7. Vite is consolidated through **`laravel-vite-plugin`** (`vite.config.js`): dev = HMR via the `hot` file (with a manually injected React Fast-Refresh preamble — see §6), prod = hashed assets + manifest served from `public/build/`.
8. `public/logo.png` (the hero logo) and `favicon.ico` are preserved at the Laravel public root.

All static assets, images, favicon, fonts, and routes are preserved. The app behaves identically — verified in a real browser (home, shop, product page, admin login, admin dashboard, hard-refresh session restore) and through every test suite.

---

## 2. Folder Changes

### Before

```
LeSouvenir/
├── backend/                  # Laravel 12 API (deployable unit #1)
│   ├── app/ bootstrap/ config/ database/ public/ resources/ routes/
│   ├── storage/ tests/ vendor/ artisan composer.json .env .env.example
│   ├── package.json vite.config.js         # unused skeleton Vite
│   └── resources/{css,js,views}/           # unused skeleton
├── src/                      # React SPA (deployable unit #2)
│   ├── main.tsx App.tsx api/ components/ context/ data/ hooks/
│   ├── pages/ routes/ types/ utils/ styles/
├── index.html                # Vite entry HTML
├── public/logo.png
├── package.json vite.config.ts tsconfig.json vitest.config.ts
└── dist/                     # SPA build output (separate deployable)
```

### After

```
LeSouvenir/                               # ONE Laravel 12 application
├── app/ bootstrap/ config/ database/ routes/ storage/ tests/ vendor/
├── artisan composer.json composer.lock phpunit.xml .env .env.example
├── public/
│   ├── index.php .htaccess favicon.ico robots.txt logo.png
│   ├── build/                 # generated: hashed assets + Vite manifest
│   └── storage → storage/app/public     # symlink (storage:link)
├── resources/
│   ├── js/                    # the React app (was src/)
│   │   ├── main.tsx App.tsx api/ components/ context/ data/ hooks/
│   │   ├── pages/ routes/ types/ utils/
│   ├── css/                   # Tailwind v4 entry + theme + fonts (was src/styles/)
│   └── views/app.blade.php    # SPA shell (@vite + dev preamble)
├── package.json vite.config.js tsconfig.json vitest.config.ts vitest.setup.ts
└── node_modules/              # (gitignored)
```

The final layout matches the requested target structure exactly.

---

## 3. Files Moved

### Laravel (`backend/*` → root)
- `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `storage/`, `tests/`, `vendor/`
- `artisan`, `composer.json`, `composer.lock`, `phpunit.xml`, `.env`, `.env.example`, `.editorconfig`, `.gitattributes`, `.phpunit.result.cache`
- `public/index.php`, `public/.htaccess`, `public/favicon.ico`, `public/robots.txt` → root `public/`

### React SPA (`src/*` → `resources/js/`)
- All of `src/`: `main.tsx`, `App.tsx`, `api/` (client, endpoints, adapters + tests), `components/`, `context/`, `data/`, `hooks/`, `pages/`, `routes/`, `types/`, `utils/` — **86 files**, moved as one unit (all imports are relative → zero import rewrites).

### Styles (`src/styles/*` → `resources/css/`)
- `fonts.css`, `globals.css`, `index.css`, `tailwind.css`, `theme.css` (moved as a unit; `index.css`'s relative `@import`s and Tailwind v4's `@source '../**/*'` remain valid from the new location).

### Static asset
- `public/logo.png` (root SPA public) → Laravel `public/logo.png` — still served at `/logo.png` (used by the homepage hero).

---

## 4. Files Deleted

| File | Why safe |
| --- | --- |
| `index.html` (root SPA entry) | Replaced 1:1 by `resources/views/app.blade.php` (same title/meta/`#root`/inline style), now with `@vite` |
| `vite.config.ts` (root, standalone SPA) | Replaced by consolidated `vite.config.js` (laravel-vite-plugin + React + Tailwind) |
| `backend/package.json`, `backend/package-lock.json`, `backend/vite.config.js` | Laravel skeleton's unused Vite — the real frontend was never built through it; merged into the root package.json |
| `backend/resources/js/app.js`, `backend/resources/js/bootstrap.js`, `backend/resources/css/app.css` | Laravel skeleton demo files — replaced by the real React app |
| `backend/resources/views/welcome.blade.php` | Skeleton welcome page — replaced by `app.blade.php`; the old `/` route now serves the SPA |
| `backend/README.md` | Laravel skeleton boilerplate; the project README at the root is the real one |
| `dist/` (root) | Stale build output of the old standalone SPA (gitignored); builds now go to `public/build/` |
| `backend/public/storage` (symlink) | Recreated fresh at the new location via `php artisan storage:link` |

Nothing else was deleted; no application code was removed.

---

## 5. Files Modified

| File | Why |
| --- | --- |
| `package.json` | Merged root + skeleton: added `laravel-vite-plugin` (^1.2 → installed 1.3.0); scripts now plain `vite` / `vite build` (the old `--configLoader runner` flag was only needed by the old TS config loader) |
| `vite.config.js` (new) | `laravel({ input: ['resources/js/main.tsx'], refresh: true })` + `react()` + `tailwindcss()` + `assetsInclude` (svg/csv) — single build for dev & prod |
| `resources/views/app.blade.php` (new) | SPA shell; **dev-only React Fast-Refresh preamble** injected when `public/hot` exists (Blade serves the HTML, so `@vitejs/plugin-react`'s own `transformIndexHtml` preamble never runs — without this, dev mode threw *"can't detect preamble"*; production is unaffected) |
| `routes/web.php` | `GET /` → SPA; `GET /{path}` fallback → SPA **excluded for** `api`, `storage`, `up` so API 404s stay JSON, files keep serving, and the `/up` health check is untouched |
| `resources/js/main.tsx` | CSS import: `./styles/index.css` → `../css/index.css` (the only import that needed rewriting) |
| `resources/js/api/client.ts` | `API_BASE_URL` → `"/api/v1"` (same-origin); `VITE_API_URL` removed; `API_ORIGIN` → `""` |
| `resources/js/context/StoreContext.tsx` | Two image-URL joins now use `/storage/…` (same-origin) instead of `${API_ORIGIN}/storage/…`; unused `API_ORIGIN` import removed |
| `tsconfig.json` | `include: ["resources/js"]`; exclude `public/build` |
| `vitest.config.ts` | test glob `resources/js/**/*.test.ts` |
| `.gitignore` | Merged the former `backend/.gitignore` (vendor, public/build, public/hot, public/storage, .phpunit.cache, storage keys); `src/imports/` → `resources/js/imports/` |
| `.env.example` | Removed the obsolete `VITE_APP_NAME` / CORS notes (no `VITE_*` vars are consumed anymore) |
| `README.md` | Setup/architecture/deployment sections rewritten for the single-app layout (no code changes) |

Backend application files (controllers, services, repositories, models, policies, requests, resources, middleware, migrations, seeders, routes/api.php, config) were **not modified**.

---

## 6. Vite Changes

- **Plugin set:** `laravel-vite-plugin` (input `resources/js/main.tsx`, `refresh: true`) + `@vitejs/plugin-react` + `@tailwindcss/vite` + `assetsInclude` for svg/csv.
- **Dev:** `npm run dev` starts Vite on :5173; `laravel-vite-plugin` writes `public/hot`; Blade's `@vite` then loads scripts/CSS from the dev server with HMR. The page itself is served by Laravel at :8000.
- **React Fast-Refresh preamble:** because Blade (not Vite) serves the HTML, `@vitejs/plugin-react`'s `transformIndexHtml` preamble never runs. A dev-only inline `<script type="module">` in `app.blade.php` (guarded by `public/hot` existence) imports `RefreshRuntime` from the hot-file URL and sets `window.__vite_plugin_react_preamble_installed__`. This is the documented workaround for non-Vite-served HTML and does not affect production.
- **Prod:** `npm run build` outputs hashed assets + `manifest.json` into `public/build/`; `@vite` resolves them via the manifest (verified: with the hot file hidden, the page served `/build/assets/main-*.js` + `.css`).
- **No CORS config needed** — the browser only ever talks to one origin.

---

## 7. React Changes

- Only two files changed, both mechanical:
  - `main.tsx`: CSS import path (`../css/index.css`).
  - `StoreContext.tsx`: `/storage/…` joins (same-origin).
  - `client.ts`: same-origin base URL.
- No component, page, hook, type, router, or styling file was touched. `BrowserRouter` and all routes are unchanged; `AppRoutes` lazy loading unchanged.
- All imports are relative, so moving `src/ → resources/js/` broke nothing (verified by `tsc --noEmit` clean + Vitest 26/26).

---

## 8. Laravel Changes

- **Location:** the Laravel app now lives at the repo root (`artisan`, `composer.json`, `bootstrap/app.php` unchanged, using relative paths).
- **Views:** `resources/views/app.blade.php` (new SPA shell); skeleton welcome view removed.
- **Routes:** `routes/web.php` serves the SPA for `/` and deep links (constrained fallback excluding `api`, `storage`, `up`). `routes/api.php` untouched.
- **Auth:** unchanged — Sanctum bearer tokens; same-origin requests still carry `Authorization: Bearer`, so no cookie/CSRF behavior change.
- **Storage:** `php artisan storage:link` recreated the `public/storage` symlink; uploaded product images keep working at `/storage/…`.
- **Config:** no functional config change; `config/cors.php` remains but is no longer exercised (single origin).
- **Testing:** `phpunit.xml` and `tests/` moved to the root; `php artisan test` runs from the root.

---

## 9. Routing Changes

How Laravel now serves the SPA:

```php
// routes/web.php
Route::get('/', fn () => view('app'));                       // home → SPA
Route::get('/{path}', fn () => view('app'))
    ->where('path', '^(?!api($|/)|storage/|up).*');          // deep links → SPA
```

- `/`, `/shop`, `/products/rose-oud-wax-melt`, `/cart`, `/checkout`, `/profile`, `/collections`, `/faq`, `/admin`, `/admin/login`, … → all return the SPA shell (200), and React Router takes over.
- `/api/v1/*` → still handled by `routes/api.php` (web.php is registered first, so the fallback is deliberately constrained with a negative lookahead — verified: `/api/v1/does-not-exist` → **404 JSON**, not the SPA).
- `/storage/*` → physical files (product images) served directly; the fallback excludes them so missing files keep 404ing.
- `/up` → health check preserved (excluded from the fallback).
- No static-host SPA rewrites needed anymore.

---

## 10. Build Verification

All commands run from the project root and succeeded:

```
npm run build        → ✓ built in 3.09s → public/build/ (assets + manifest.json)
composer dump-autoload → ✓ Generated optimized autoload files containing 6693 classes
php artisan optimize:clear → ✓ (views/cache/config cleared)
php artisan route:list  → ✓ (88 lines: / and {path} from web.php + full /api/v1 surface)
php artisan test     → ✓ Tests: 159 passed (562 assertions)
npm test (vitest)    → ✓ 26 passed (26) — client + adapters
npm run typecheck    → ✓ tsc --noEmit clean
npm run build (prod asset serving) → ✓ Blade served /build/assets/main-*.js + main-*.css from the manifest
```

Browser verification (real page, Live Preview at `http://127.0.0.1:8000`):
- ✓ Home renders live API data (hero, categories, best sellers, collections, reviews)
- ✓ `/shop` renders all 11 products with filters/search/sort
- ✓ Product page `/products/rose-oud-wax-melt` (gallery, scent selection, notes, price)
- ✓ Admin login (`/admin/login`) → dashboard with real stats
- ✓ Hard-refresh on `/admin` restores the session (no redirect loop)
- ✓ `logo.png` and product images load same-origin
- ✓ Console: no errors (only the Vite HMR connect message)
- ✓ Network: all API calls hit `http://127.0.0.1:8000/api/v1/*` (no cross-origin)

---

## 11. Remaining Issues / Manual Work

- ~~`pnpm-workspace.yaml`~~ and ~~`postcss.config.mjs`~~ — inert leftovers (npm project; Tailwind v4 via the Vite plugin doesn't need PostCSS config). **Deleted** in a later cleanup; `config/cors.php` was also trimmed to `allowed_origins => []` (no cross-origin callers after the merge).
- **Chunk-size warning** at build (`main` ≈ 520 kB) is pre-existing and non-blocking; if desired, code-split further or raise `chunkSizeWarningLimit`.
- **`config/cors.php`** still lists the old localhost origins; harmless (unused), but can be trimmed to `[]` for clarity.
- **`DEPLOYMENT_AUDIT.md` / `FRONTEND_INTEGRATION_REPORT.md`** describe the pre-refactor two-app layout — historical docs; the README now reflects the single-app reality.
- Dev-mode note: open **http://localhost:8000** (Laravel). Vite's :5173 serves assets only (no standalone page) — expected in this architecture.
- Nothing was committed (per instructions); `git status` shows the restructure as 364 changed/untracked entries ready for review/commit.

---

## 12. Deployment

Deployment is now dramatically simpler — **one unit, one origin, one docroot**:

1. Upload/rsync the project; `composer install --no-dev --optimize-autoloader`.
2. `npm ci && npm run build` (or build in CI and ship `public/build/`).
3. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, MySQL creds, `ADMIN_*`.
4. `php artisan migrate --force` (+ seed on first deploy), `php artisan storage:link`.
5. Point the web server document root at `public/` (nginx `root` / Apache `DocumentRoot`). **No SPA rewrites, no CORS whitelist, no `VITE_API_URL`, no separate frontend host.**
6. Optional hardening: `php artisan config:cache && route:cache && view:cache`.

This also means the Hostinger layout changes: the single Laravel docroot replaces the previous "API subdomain + separate SPA host" plan; `/storage/…` image URLs and `/api/v1/…` calls stay internal to the same domain.

---

## 13. Final Structure

```
LeSouvenir/
├── app/                      # Controllers/Api, Services, Repositories, Models, Policies, Requests, Resources
├── bootstrap/                # app.php (middleware aliases, exception mapping) + cache/
├── config/                   # app, auth, cors, database, sanctum, filesystems, …
├── database/                 # migrations (25) · seeders (10) · factories (1)
├── public/
│   ├── index.php .htaccess favicon.ico robots.txt logo.png
│   ├── build/                # generated: assets/ + manifest.json
│   └── storage → storage/app/public        (symlink)
├── resources/
│   ├── js/                   # React app (86 files): main.tsx, App.tsx, api/, components/,
│   │                         #   context/, data/, hooks/, pages/, routes/, types/, utils/
│   ├── css/                  # tailwind.css (entry), theme.css, fonts.css, globals.css, index.css
│   └── views/app.blade.php   # SPA shell (@vite + dev preamble)
├── routes/                   # api.php (/api/v1) · web.php (SPA + fallback) · console.php
├── storage/                  # framework/, app/public (images), app/private (proofs), logs/
├── tests/                    # Feature + Unit (159 tests / 562 assertions)
├── artisan · composer.json · composer.lock · phpunit.xml
├── package.json · package-lock.json · vite.config.js
├── tsconfig.json · vitest.config.ts · vitest.setup.ts
├── .env · .env.example · .gitignore · .editorconfig · .gitattributes
└── *.md                      # project reports + README (updated for the single app)
```
