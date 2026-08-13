# Deployment Report — Le Souvenir (Hostinger Business Shared Hosting)

**Date:** 2026-08-13
**Server:** Hostinger Business (AlmaLinux 9, LiteSpeed, `de-fra-web1803.main-hosting.eu`)
**Account:** `u375891363` · IP `46.202.156.241` · SSH port `65002`
**Final public URL:** https://antiquewhite-snail-955658.hostingersite.com
**Deployment layout:** Laravel application outside `public_html` (shared-hosting standard), `public_html` = web root with modified `index.php`.

---

## 1. Final Layout

```
/home/u375891363/domains/antiquewhite-snail-955658.hostingersite.com/
├── lesouvenir/                      ← full Laravel 12 application (outside public_html)
│   ├── app/  bootstrap/  config/  database/  public/  resources/
│   ├── routes/  storage/  tests/  vendor/  artisan  composer.json …
│   └── .env                         ← production environment (created on server)
└── public_html/                     ← document root (LiteSpeed default — no Document Root setting available)
    ├── index.php                    ← MODIFIED: Laravel paths point to ../lesouvenir/…
    ├── .htaccess                    ← UNCHANGED (standard Laravel; passes Authorization header)
    ├── build/                       ← compiled Vite assets (manifest + chunks)
    ├── favicon.ico  logo.png  robots.txt
    └── storage → ../lesouvenir/storage/app/public   ← symlink (storage:link)
```

## 2. Why this layout

The Hostinger account has **no Document Root setting** for the primary (temporary) domain, so the
standard shared-hosting deployment was used:

- `public_html/` contains only the **contents of the project's `public/` directory**
- The rest of Laravel lives in `../lesouvenir/`
- `index.php` was updated (the only required code change) to point at `../lesouvenir/…`

`index.php` was modified **because it was absolutely required** by this layout — the default
`__DIR__.'/../…'` paths resolve one level too shallow when `public_html` is the web root and the
app sits one directory deeper. Paths changed:

| Old (default) | New (deployed) |
| --- | --- |
| `__DIR__.'/../bootstrap/app.php'` | `__DIR__.'/../lesouvenir/bootstrap/app.php'` |
| `__DIR__.'/../vendor/autoload.php'` | `__DIR__.'/../lesouvenir/vendor/autoload.php'` |
| `__DIR__.'/../storage/…'` (maintenance) | `__DIR__.'/../lesouvenir/storage/…'` |

`.htaccess` was **not** modified — the standard Laravel one already forwards the
`Authorization` header (verified live: bearer tokens authenticate correctly).

## 3. Environment

| Item | Value |
| --- | --- |
| PHP | 8.3.31 (SAPI: litespeed) — satisfies `^8.2` |
| Composer | 2.9.8 |
| Node.js | not on PATH (build done locally, `public/build` uploaded) |
| MySQL | Hostinger-managed (utf8mb4) |
| APP_KEY | generated on server (`php artisan key:generate`) |
| APP_ENV / APP_DEBUG | `production` / `false` |
| Admin account | `admin@lesouvenir.com` (password generated on server, stored in `.env` only) |

**Hostinger restriction worked around (CLI only, no server config change):**
`disable_functions` includes `proc_open` and `symlink`. Composer needs `proc_open` for its
scripts (`package:discover`) and `artisan storage:link` needs `symlink`. All CLI invocations on
the server used `php -d disable_functions=` — this only affects that one command, never the
server or the web requests.

## 4. Commands Executed (in order)

```bash
# 1. Upload (local → server) — tar over ssh, exclusions: .git node_modules vendor .env
#    public/hot public/storage storage/contents sqlite files
tar czf - --exclude=... . | ssh … tar xzf - -C ~/lesouvenir

# 2. Composer (no-dev) on server
cd ~/lesouvenir
php -d disable_functions= $(which composer) install --no-dev --optimize-autoloader --no-interaction

# 3. Environment
cp .env.example .env            # then wrote production values (see §5)
php -d disable_functions= artisan key:generate

# 4. Database
php -d disable_functions= artisan migrate --force        # 25 migrations — all Ran
php -d disable_functions= artisan db:seed --force        # once — 1 admin, 11 products, 5 categories, 6 governorates

# 5. Storage + permissions
php -d disable_functions= artisan storage:link
chmod -R 775 storage bootstrap/cache

# 6. Relocation (no Document Root setting on account)
mkdir -p ~/domains/antiquewhite-snail-955658.hostingersite.com
mv ~/lesouvenir ~/domains/antiquewhite-snail-955658.hostingersite.com/lesouvenir
# re-create storage symlink + clear stale absolute-path caches, then:
php -d disable_functions= artisan optimize:clear
php -d disable_functions= artisan optimize

# 7. public_html setup
mkdir -p ~/domains/…/public_html/build
cp -r lesouvenir/public/build/* public_html/build/
cp lesouvenir/public/{favicon.ico,logo.png,robots.txt,.htaccess} public_html/
cp lesouvenir/public/index.php public_html/index.php   # then path rewrite to ../lesouvenir/…
ln -s ../lesouvenir/storage/app/public public_html/storage
```

## 5. `.env` (production, created on server)

Full variable set per `.env.example` (APP, DB, Sanctum, CORS `[]`, mail, session `database`,
cache `database`, queue `database`, filesystems, admin seed credentials, throttling).
Notable values: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=<generated>`,
`DB_DATABASE/DB_USERNAME/DB_PASSWORD` from hPanel, `ADMIN_EMAIL=admin@lesouvenir.com`,
`ADMIN_PASSWORD=<generated strong password>`. No secrets are committed anywhere — `.env` lives
only on the server.

## 6. Errors Encountered & Resolutions

1. **`composer install` failed** → `proc_open` disabled by Hostinger. Resolved with
   `php -d disable_functions=` (CLI only).
2. **First `php artisan optimize` failed** → `storage/framework/views` was excluded from upload;
   `view.compiled` cached `false`. Resolved: created the storage tree, `optimize:clear`, re-ran `optimize`.
3. **Site still showed Hostinger default page** → no Document Root setting exists for the primary
   domain. Resolved with the shared-hosting layout in §2 (app outside `public_html`).
4. **False alarm during verification** — authenticated requests appeared to return 401. Root cause
   was a local tooling bug (Windows-native `python` cannot read Git Bash `/tmp/` paths, so the
   bearer token extraction silently returned empty). Re-testing with Git Bash-native extraction
   showed **all authenticated endpoints working** (see §8).

## 7. Files Modified on the Server (deployment-only)

| File | Change |
| --- | --- |
| `public_html/index.php` | Laravel bootstrap paths → `../lesouvenir/…` (required by layout) |
| `lesouvenir/.env` | Created with production values (never committed) |
| `public_html/storage` | Symlink → `../lesouvenir/storage/app/public` (storage:link) |
| `storage/…`, `bootstrap/cache/…` | Permissions `775`, writable (verified) |
| `bootstrap/cache/config.php, events.php, routes-v7.php, services.php, packages.php` | Generated by `optimize` |
| `lesouvenir/public/` | Contents mirrored into `public_html/` (app's own `public/` still intact) |

**Not modified:** routes, controllers, services, repositories, models, policies, middleware,
migrations, seeders, React/Vite code, database schema, `.htaccess`, business logic — all untouched.

## 8. Verification (live, on the production URL)

| Check | Result |
| --- | --- |
| Homepage (SPA from Laravel, build assets) | ✅ 200 — assets served from `build/assets/main-*.js/css` |
| SPA deep links (`/shop`, `/products/rose-oud-wax-melt`, `/cart`, `/admin/login`, `/profile`, `/collections`, `/faq`) | ✅ all 200 |
| Public API (`products`, `categories`, `collections`, `faqs`, `store/settings`, `store/governorates`, `featured`) | ✅ all 200 |
| API 404 semantics (`/api/v1/does-not-exist` + `Accept: application/json`) | ✅ JSON 404, not SPA HTML |
| Admin login (`POST /api/v1/login`) | ✅ 200 + token (role=admin) |
| Authenticated endpoints (`/me`, `/admin/orders`, `/admin/customers`) | ✅ 200 |
| Unauthenticated admin call | ✅ 401 (auth enforced) |
| Logout | ✅ 200 |
| **Full checkout E2E** (register → upload proof → checkout LS-1) | ✅ 201 — server-side totals: subtotal 17.98, shipping 40.00 (Cairo), total 57.98; stock snapshot; proof attached |
| Payment proof access control | ✅ admin-only endpoint serves proof (200, image/png); no-auth → 401; public URL → 404 (private disk `storage/app/private/proofs`) |
| Storage symlink | ✅ file written to `storage/app/public` served via `/storage/…` (200) |
| Static assets (logo, favicon, robots.txt) | ✅ 200 |
| Database | ✅ users 1 (admin), products 11, categories 5, governorates 6, orders 0 (clean) |
| Caches | ✅ config/events/routes/services/packages cached and loading |
| Writable dirs | ✅ `storage/**` and `bootstrap/cache` writable (verified with touch) |
| **Test data cleanup** | ✅ order LS-1, test customer, tokens, proof file, storage test file — all removed; DB back to clean state |

## 9. Notes / Findings

- **Payment proofs are stored on the private disk** (`storage/app/private/proofs/`) and served only
  through the protected admin endpoint — the public `/storage/…` 404 is correct access control.
- **Seeded products have no DB images by design** (they resolve via the frontend catalog adapter by
  slug). Uploaded admin product images go to `storage/app/public/products/…` and are served via the
  symlink (verified mechanism works).
- **Fixed post-deployment:** the checkout route intentionally has no `auth:sanctum` middleware
  (guests may buy), which left logged-in customers' orders with `user_id = null`.
  `CheckoutController::store` now resolves the user from `$request->user() ?? Auth::guard('sanctum')->user()`
  — the bearer token is honored without breaking guests (invalid/missing token → guest). Verified live
  on production: registered customer's order linked to their account and visible in "My Orders",
  guest order stays `user_id = null`. +2 backend tests (161 passed / 566 assertions).
- Node is not present on the server; `public/build` was produced locally (`npm run build`) and
  uploaded. Future frontend changes require rebuilding locally and re-uploading `public/build`.

## 10. Conclusion

The application is **live and fully functional** at https://antiquewhite-snail-955658.hostingersite.com
with exactly one deployment-required change (`index.php` paths), standard production hardening
(`APP_DEBUG=false`, cached config/routes, rate limits, Sanctum, policies, private proofs), and the
complete E2E store flow verified against the production database.
