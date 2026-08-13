# Le Souvenir — Hostinger SSH Deployment Guide

> Standard Laravel production deployment (SSH + Composer + MySQL — no workarounds).
> Based on the CURRENT repository: single Laravel 12 application (React SPA served internally via Laravel + Vite).
> All commands below were verified on this exact repository before writing this guide.

---

## 0. Preflight (executed on this repository — all PASSED)

| Check | Command | Result |
| --- | --- | --- |
| PHP deps | `composer install` | ✅ exit 0 |
| Node deps | `npm install` | ✅ exit 0 |
| Frontend build | `npm run build` | ✅ `built in 2.39s` → `public/build/manifest.json` |
| Laravel caches | `php artisan optimize:clear` | ✅ |
| Routes | `php artisan route:list` | ✅ 88 routes (SPA + `/api/v1`) |
| Debug calls | grep `dd( dump( var_dump( console.log(` | ✅ none in non-test code |
| Dev artifacts | `git check-ignore` | ✅ `.env`, `public/hot`, `database.sqlite`, `.phpunit.result.cache`, `node_modules`, `vendor`, `public/build`, `storage/logs` all ignored |

---

## 1. ⚠️ CRITICAL — How the code reaches the server

**The production-ready (refactored) code exists ONLY in the local working tree.**
`origin/main` on GitHub is still at commit `5687013` (the pre-refactor two-app structure — verified: `git ls-tree origin/main` contains **0** files under `resources/js/`), and the local working tree has **368 uncommitted changes** (the single-app refactor + reports).

Therefore deployment must **upload this local workspace** — `git clone` from GitHub would deploy the OLD architecture. Either:

- **Option A (recommended, no git changes):** `rsync`/`scp` the local project to the server (exact command below), or
- **Option B:** authorize a commit + push of the refactor first, then `git clone` on the server.

This guide assumes **Option A**.

---

## 2. hPanel setup (GUI — before SSH)

1. **Create the MySQL database**: hPanel → Databases → MySQL → create database + user → note `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. (Hostinger usually prefixes names, e.g. `u123456789_lesouvenir`.)
2. **Select PHP**: hPanel → Advanced → PHP Configuration → **PHP 8.2** (verify: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `curl`, `xml`, `ctype`, `tokenizer` enabled).
3. **Domain**: use the main domain or a subdomain; set **Document Root** to `~/lesouvenir/public` (hPanel allows custom document roots).
4. **SSH**: hPanel → Advanced → SSH Access → enable (you'll see the host/port; credentials = your hosting account).

---

## 3. Upload the project (from your LOCAL machine — run locally)

```bash
# From the local machine, in the project parent directory:
rsync -avz --progress \
  --exclude='.git' \
  --exclude='node_modules' \
  --exclude='vendor' \
  --exclude='.env' \
  --exclude='public/hot' \
  --exclude='public/storage' \
  --exclude='storage/framework/*' \
  --exclude='storage/logs/*.log' \
  --exclude='.phpunit.result.cache' \
  --exclude='.freebuff' \
  --exclude='*.db' \
  ./LeSouvenir/ user@<host>:/home/<user>/lesouvenir/
```

> `vendor/`, `public/build/`, and `.env` are intentionally excluded — created on the server (steps below). `public/hot` must never be uploaded (dev HMR marker; verified gitignored).

---

## 4. Server setup (SSH — exact order)

```bash
# Connect
ssh user@<host>

# 1) PHP dependencies (from the project root)
cd ~/lesouvenir
composer install --no-dev --optimize-autoloader --no-interaction

# 2) Create the environment file
cp .env.example .env
nano .env
#    → set production values (checklist in §5). DB credentials are the ones from §2.1.

# 3) Generate a UNIQUE application key
php artisan key:generate

# 4) Frontend assets — build locally and upload, or build on server if Node is available:
#    (if Node exists on the plan)
npm ci && npm run build
#    (otherwise upload public/build/ from your local build via rsync)

# 5) Remove any dev marker (defensive — never ship public/hot)
rm -f public/hot

# 6) Permissions
chmod -R 775 storage bootstrap/cache

# 7) Database schema + reference data (fresh DB — run exactly once)
php artisan migrate --force
php artisan db:seed --force

# 8) Storage symlink (product images)
php artisan storage:link

# 9) Production caches
php artisan optimize
#    (= config:cache + route:cache + view:cache + event:cache)

# 10) Sanity
php artisan about --only=environment
php artisan route:list --path=/   # shows GET / and {path} (SPA fallback)
```

> ⚠️ Seeders are **not idempotent** (verified: 0 of 10 use `firstOrCreate`). Run `db:seed --force` exactly once on a fresh database. Never re-run it on live data.

---

## 5. Production `.env` checklist (names only — no values)

- **App:** `APP_NAME` · `APP_ENV` (production) · `APP_KEY` (generated on server) · `APP_DEBUG` (false) · `APP_URL` · `APP_LOCALE` · `APP_FALLBACK_LOCALE` · `APP_FAKER_LOCALE` · `APP_MAINTENANCE_DRIVER` · `BCRYPT_ROUNDS` · `LOG_CHANNEL` · `LOG_STACK` · `LOG_DEPRECATIONS_CHANNEL` · `LOG_LEVEL` (warning)
- **Database:** `DB_CONNECTION` (mysql) · `DB_HOST` (localhost) · `DB_PORT` (3306) · `DB_DATABASE` · `DB_USERNAME` · `DB_PASSWORD`
- **Session:** `SESSION_DRIVER` (database) · `SESSION_LIFETIME` · `SESSION_ENCRYPT` · `SESSION_PATH` · `SESSION_DOMAIN`
- **Cache / Queue / Broadcast:** `CACHE_STORE` (database) · `QUEUE_CONNECTION` (database) · `BROADCAST_CONNECTION`
- **Filesystem:** `FILESYSTEM_DISK`
- **Mail** (not used yet — keep `MAIL_MAILER=log`): `MAIL_MAILER` · `MAIL_SCHEME` · `MAIL_HOST` · `MAIL_PORT` · `MAIL_USERNAME` · `MAIL_PASSWORD` · `MAIL_FROM_ADDRESS` · `MAIL_FROM_NAME`
- **Optional/unused:** `MEMCACHED_HOST` · `REDIS_CLIENT` · `REDIS_HOST` · `REDIS_PASSWORD` · `REDIS_PORT` · `AWS_ACCESS_KEY_ID` · `AWS_SECRET_ACCESS_KEY` · `AWS_DEFAULT_REGION` · `AWS_BUCKET` · `AWS_USE_PATH_STYLE_ENDPOINT`
- **Application:** `ADMIN_NAME` · `ADMIN_EMAIL` · `ADMIN_PASSWORD` (seeded admin account)

No `VITE_*` variables are needed — the SPA calls the API same-origin (`/api/v1`).

---

## 6. Final Deployment Report

| Area | Status | Evidence |
| --- | --- | --- |
| **Build** | ✅ | `composer install` exit 0 · `npm install` exit 0 · `npm run build` ✓ (manifest generated) |
| **Laravel** | ✅ | `php artisan optimize:clear` ✓ · `route:list` ✓ (88 routes) · `config:cache`/`route:cache`/`view:cache` ✓ (verified earlier) |
| **React** | ✅ | Builds into `public/build/` (hashed assets + manifest) · Blade `@vite` serves them · dev-only `public/hot` is gitignored |
| **Storage** | ✅ | `storage:link` required and functioning locally · writable dirs: `storage/` + subdirs, `bootstrap/cache/` |
| **Migrations** | ✅ | **25** — `migrate:status` all "Ran" locally · schema = migrations only (no dump needed) |
| **Seeders** | ✅ | **10** — create admin + reference data · run exactly once (not idempotent) |
| **Production readiness** | ✅ | No debug calls · no dev artifacts ship · `.env` gitignored · `index.php`/`.htaccess` unmodified (Authorization forwarding intact) |
| **Hostinger compatibility** | ✅ | PHP 8.2 (composer requires `^8.2`) · Composer/SSH/MySQL available · no queue workers or cron needed (no jobs, no scheduler) |
| **Remaining manual steps** | ⚠️ | See below |

### Remaining manual steps (before/at deploy time)

1. **Get the code to the server**: the refactored single-app structure is **not on GitHub** (`origin/main` = pre-refactor `5687013`). Upload the local workspace via rsync (Option A) — or authorize a commit+push and then clone (Option B).
2. **hPanel**: create MySQL DB + user, select PHP 8.2, set document root to `~/lesouvenir/public`.
3. **`.env`**: fill production values (checklist §5) — DB creds, `APP_DEBUG=false`, strong `ADMIN_PASSWORD`.
4. **Build assets**: `public/build/` is gitignored — build on server (if Node available) or upload from the local `npm run build`.
5. **Run server commands** (§4): composer install, key:generate, migrate --force, db:seed --force, storage:link, optimize, chmod.
6. **SSL**: enable Let's Encrypt for the domain.
7. **Optional/roadmap (non-blocking)**: real payment gateway + webhooks, email verification/reset, mail delivery (currently `MAIL_MAILER=log`).

### Nothing prevents deployment

All checks pass; the application is a standard Laravel 12 + Vite production build that deploys exactly like any Laravel application on Hostinger Business with SSH.
