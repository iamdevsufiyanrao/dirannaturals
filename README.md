# Diran Naturals — Ecommerce Store

Online store for **Diran Naturals** (natural foods: desi ghee, honey, panjeeri and more), with a customer storefront, a checkout flow, customer accounts and an admin dashboard.

**Live:** https://dirannaturals.com

## Stack

| Part | Tech | Folder |
|---|---|---|
| Storefront | Next.js 16, React 19, TypeScript (`output: standalone`) | [`next-frontend/`](next-frontend) |
| API | Laravel 13, PHP 8.3, MySQL | [`laravel-api/`](laravel-api) |
| Admin dashboard | Static HTML / CSS / JS, talks to the Laravel API | [`admin/`](admin) |
| Legacy | Original static pages + Node.js/SQLite server (kept for reference and data import) | repo root |
| Deploy | Packaging and server setup scripts for cPanel hosting | [`deploy/`](deploy) |

```
Browser ──► Next.js storefront ──(/api/* rewrite)──► Laravel API ──► MySQL
              │
Admin  ──► /admin (static) ───────────────────────► Laravel API (/api/admin/*)
```

## Features

**Storefront**
- Home, product listing, product detail (PDP), categories
- Cart drawer, cart page and checkout (orders with coupon support)
- Customer register / login / forgot & reset password / account page
- Articles (blog) and product reviews

**Admin**
- Dashboard with order and sales overview
- Products, categories, articles, coupons, customers and reviews (CRUD)
- Order management and status updates
- Media uploads, Instagram sync
- Store, contact, shipping, payment and social settings

## API overview

Public (`/api`):

| Method | Endpoint |
|---|---|
| GET | `/storefront`, `/products`, `/products/{slug}`, `/categories/{slug}`, `/articles`, `/articles/{slug}` |
| POST | `/orders`, `/reviews`, `/coupons/validate` |
| POST | `/account/register`, `/account/login`, `/account/logout`, `/account/forgot`, `/account/reset` |
| GET | `/account/me` |

Admin (`/api/admin`, session login required):

| Method | Endpoint |
|---|---|
| POST | `/login`, `/logout` · GET `/me`, `/dashboard` |
| POST / PUT / DELETE | `/{entity}`, `/{entity}/{id}` (products, categories, articles, coupons, customers…) |
| PATCH | `/orders/{id}`, `/reviews/{id}` |
| PUT | `/settings` · POST `/media`, `/instagram/sync` |

See [`laravel-api/routes/web.php`](laravel-api/routes/web.php) and [`laravel-api/app/Http/Controllers/Api`](laravel-api/app/Http/Controllers/Api).

## Local setup

### Requirements
- PHP 8.3+, Composer
- MySQL 8 (or MariaDB)
- Node.js 22+

### 1. Laravel API

```bash
cd laravel-api
composer install
cp .env.example .env          # set DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan serve             # http://127.0.0.1:8000
```

Importing data from the legacy SQLite store (optional):

```bash
php artisan list | grep -i -E "import|sqlite"   # ImportLegacyStore / CopySqliteToDatabase commands
```

### 2. Next.js storefront

```bash
cd next-frontend
npm install
npm run dev                   # http://localhost:3001
```

`/api/*` requests are proxied to `LARAVEL_API_ORIGIN` (default `http://127.0.0.1:8000`).
`npm run dev` / `build` first run `sync:legacy`, which copies the shared static scripts and styles into `next-frontend/public`.

### 3. Admin

Open `/admin` on the storefront (served from `next-frontend/public/admin`) and log in with an admin user from the database.

## Production build & deploy

```bash
cd next-frontend
npm run build                 # creates .next/standalone
```

The site runs on cPanel shared hosting:
- Laravel runs behind `public_html/laravel.php`; `.htaccess` rewrites `^api/` to it
- The Next.js standalone server runs through Passenger (Node 22) — see [`deploy/public.htaccess`](deploy/public.htaccess)
- The static admin lives in `public_html/admin`

Scripts in [`deploy/`](deploy):
- `build-package.sh` — builds the upload tarball (excludes `.env`, local DB and logs)
- `server-setup.sh` — first-time install / update on the server (migrations, keys, admin user)
- `runner.php` — temporary, key-protected helper for running commands on hosts without SSH. Replace `__SECRET__` before upload and **delete it from the server after use**.

## Environment & secrets

Never commit these (already in `.gitignore`):
- `laravel-api/.env` and any `.env.*` file (except `.env.example`)
- `data/*.sqlite` (contains customer and order data)
- Build output, `vendor/`, `node_modules/`, deploy tarballs and backups

## Project layout

```
.
├── next-frontend/      Next.js storefront (src/app, src/components, src/lib)
├── laravel-api/        Laravel API (controllers, migrations, import commands)
├── admin/              Admin dashboard (static)
├── deploy/             Build & server setup scripts
├── assets/             Images, fonts, uploads
├── lib/, server.js     Legacy Node.js server
└── *.html, *.css, *.js Legacy static storefront pages
```
