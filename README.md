# GateMart — Gated-Community Online Supermarket

A database-driven web application built for **CS334 Applied Web Programming**.
Residents of a gated community order groceries and household goods online and
have them delivered to their unit; store administrators manage the catalog and
move orders through fulfilment.

**Stack:** PHP 8.x · MySQL/MariaDB (PDO) · HTML5 + CSS + Bootstrap 5 ·
vanilla JavaScript + Fetch API · PHPMailer (SMTP) · Dompdf · Docker

---

## Features

| Area | What it does |
|---|---|
| Accounts | Registration, login, logout; passwords hashed with `password_hash`; session id regenerated on login |
| Roles | `resident` shops and manages **only their own** orders; `admin` manages the catalog and **all** orders |
| Catalog | Responsive Bootstrap product grid, category browsing, product detail pages |
| **Enhancement 1** | Live search & filtering (keyword, category, price range) via the **Fetch API**, with server-side pagination |
| Cart | Session-based cart; add/update/remove without page reload (Fetch), stock-aware |
| Checkout | Transactional order creation — price snapshot per line, stock decremented, rolled back on failure |
| Orders | Resident history + cancel (pending only, restores stock); admin status pipeline pending → delivered |
| **Enhancement 2** | Downloadable **PDF receipt** per order (Dompdf), ownership-checked |
| **Bonus enhancement** | Admin dashboard: order count, revenue (excl. cancelled), pending deliveries, low-stock list |
| **Closed community** | Registration is gated on a **lot registry** (`lots` table): residents claim a real, unclaimed lot — one household per lot. Admin manages the registry at `/admin/lots`. The lot ("Phase N Lot M") flows through profile, checkout, orders, receipts and emails. |
| **Delivery clustering** | Three fixed daily runs (11 am / 3 pm / 6 pm, cutoff 60 min before); orders deliver to the resident's **own lot** and cluster by **Phase**; residents pick a run at checkout with **live neighbour counts**; gamified **Delivery Board** (`/delivery-board`) with Fetch-polled phase clusters and cutoff countdown; cart nudge banner; admin **run manifest** grouped by phase (`/admin/runs`) |
| Email | Welcome email on registration + order confirmation email (and status-update emails) via authenticated SMTP (PHPMailer) |
| Security | PDO prepared statements everywhere, CSRF tokens on every state change, output escaping, POST-only mutations, MIME-sniffed uploads with server-controlled names, PHP execution disabled in `uploads/`, production-safe error pages |

## System requirements

- Docker Desktop (recommended), **or** PHP 8.1+ with `pdo_mysql`, `gd`, `fileinfo` and a MySQL/MariaDB server
- Composer

## Quick start (Docker)

```bash
cp .env.example .env               # defaults match docker-compose
composer install                   # or: php composer.phar install
docker compose up -d --build       # app :8080, MariaDB :3307, MailHog UI :8026
docker compose exec -T db mariadb -u gatemart -pgatemart_dev gatemart < database/init.sql
```

Open **http://localhost:8080** — mail sent by the app appears in MailHog at
**http://localhost:8026**.

## Quick start (no Docker)

```bash
cp .env.example .env               # point DB_* at your MySQL; see note below
composer install
mysql -u <user> -p <db> < database/init.sql
php -S localhost:8080 -t public dev-router.php
```

## Demonstration accounts

| Role | Email | Password | Lot |
|---|---|---|---|
| Administrator | `admin@gatemart.test` | `Admin123!` | — |
| Resident | `keisha@gatemart.test` | `Password123!` | Phase 1 Lot 12 |
| Resident | `dwayne@gatemart.test` | `Password123!` | Phase 3 Lot 7 |
| Resident | `marcia@gatemart.test` | `Password123!` | Phase 1 Lot 3 |

Registration is **closed**: new accounts must claim an unclaimed lot from the
registry (Phase 1–3, Lots 1–15 are seeded). Admins manage lots at `/admin/lots`.

## Running the tests

```bash
./vendor/bin/phpunit        # needs the database from database/init.sql reachable
                            # (tests default to 127.0.0.1:3307 — the Docker mapping)
```

## Project structure (simple MVC)

```
public/          front controller (index.php), assets, uploads (PHP exec disabled)
app/controllers/ request handling, validation flow, authorization checks
app/models/      PDO prepared-statement queries (User, Product, Order, Category)
app/views/       Bootstrap layouts + escaped presentation (no SQL in views)
app/core/        Router, Database, Auth, Csrf, Validator, Mailer, Upload, Cart…
config/          .env loader and application config
database/        init.sql (schema + demo data) and ERD (Mermaid)
docker/          PHP-Apache image; docker-compose adds MariaDB + MailHog
```

## Deployment notes

The app is host-agnostic: every credential and host value comes from `.env`
(see `.env.example`; never commit the real file). Production needs HTTPS, a
MySQL/MariaDB database loaded from `database/init.sql`, and SMTP credentials
that allow outbound mail. Set `APP_ENV=production` to disable error detail.

## Database notes

`database/init.sql` recreates the full schema (including the `lots` registry)
and seeds demo data — re-import it to reset to a clean demo state. The lot
registry is a greenfield reset; there is no in-place migration from the older
free-text "unit" column. Delivery cutoffs follow `APP_TIMEZONE` (default
`America/Jamaica`).

## Known limitations

- Payment is collected on delivery — no online payment gateway (out of scope).
- Single store per deployment (no multi-vendor marketplace).
- Order status emails are best-effort: a mail outage never blocks the order.
- **Closed registration verifies a valid, unclaimed lot — not identity.** Anyone
  who knows the community's phase/lot scheme could claim an empty lot. True
  identity proof would need per-lot invite codes or admin-created accounts
  (planned hardening). WhatsApp notifications are also deferred to after launch.
