# GateMart — Gated-Community Online Store · Design Document

*CS334 Applied Web Programming Project · Design doc · 2026-12-02*

> Working title **GateMart** (easy to rename — it fills the rubric's "Project title" field).

## 1. Intent and the why

Residents of a gated community currently have no simple, trusted way to order
groceries and household goods for delivery *inside the gate*. GateMart is the
community's own online store: residents log in, browse the catalog, place an
order for delivery to their unit, and track it. Store staff manage the catalog
and move each order through fulfillment.

This is a school project (CS334), so the second "why" is to demonstrate every
graded capability — auth, roles, CRUD with ownership, validation, security,
email, MVC, and two enhancements — through a believable real-world workflow.

## 2. Goals, non-goals, anti-goals

**Goals**
- Residents can register, log in, browse/search products, build a cart, place a
  delivery order, and view *their own* order history.
- Store admins can manage the product catalog (full CRUD, with product images)
  and manage *all* orders (advance status pending → delivered).
- Two transactional emails: welcome-on-registration and order-confirmation.
- Two graded enhancements (search & filtering, PDF receipt) + one bonus
  (admin dashboard stats). Live search implemented via the Fetch API.
- Every essential security control from the rubric, demonstrable in the running
  app and locatable in the code.

**Non-goals**
- No real online payment. Checkout records an order as "cash/account on
  delivery." (Keeps scope sane for the deadline; payment is not a rubric item.)
- No multi-vendor marketplace — one community-run store only.
- No pickup scheduling — delivery-to-unit only.
- No native mobile app — responsive Bootstrap web only.

**Anti-goals (would make this a failure even if it "works")**
- SQL built by string concatenation anywhere; unescaped output; mutations over
  GET; authorization enforced only by hiding buttons. Any of these loses the
  security marks the rubric weights heavily.
- A framework that hides the PHP/PDO/session code the student must explain.
- One giant final commit instead of steady history.

## 3. Constraints

- **Fixed stack (from rubric):** HTML5 + CSS + Bootstrap; vanilla JS + Fetch;
  PHP 8.x; MySQL/MariaDB via PDO; Docker dev; Git/GitHub; authenticated SMTP via
  an approved PHP mail library (PHPMailer).
- **Deadline:** December 5, 2026 (3 days from design approval).
- **Must deploy** to a live HTTPS URL.
- **Solo build**, committed under the student's identity only — no AI co-author
  trailers. AI use disclosed separately via the rubric's AI-use declaration.

## 4. Approaches considered

| Approach | Verdict |
|----------|---------|
| **Lightweight custom PHP MVC** — small front controller in `public/index.php`, plus `controllers/`, `models/`, `views/`, `config/`, `src/` helpers | **Chosen.** Matches the rubric's "Simple MVC Style Organization" table exactly, keeps raw PHP/PDO/session code visible and explainable, finishable in the timeframe. |
| Full framework (Laravel/Symfony) | Rejected — hides the fundamentals the rubric grades and requires the student to explain; overkill for scope. |
| Flat page-per-file, no MVC | Rejected — rubric explicitly awards marks for MVC separation and "SQL out of views." |

**Cart storage:** kept in the PHP **session** (not a DB table) until checkout,
then persisted as `orders` + `order_items`. Simpler, fewer moving parts, and
still demonstrates sessions (a rubric item).

## 5. Roles and ownership

- **resident** (regular user): browse/search, cart, checkout, view + cancel
  *own* pending orders, download *own* PDF receipts, edit own profile.
- **admin**: product CRUD, view *all* orders, change any order's status, view
  dashboard stats. Seeded, not self-registerable.

**Ownership rule (core):** an order belongs to `orders.user_id`. A resident may
view/cancel/receipt only rows where `user_id === session user id`. Admin bypasses
ownership. Enforced in **controller code on every protected request** — never by
hiding a button. Direct ID tampering (e.g. `/orders/view?id=99`) returns 403.

## 6. Data model (ERD summary)

- **users**(id PK, name, email UNIQUE, password_hash, role ENUM('resident','admin'),
  unit_number, phone, created_at)
- **categories**(id PK, name, slug UNIQUE)
- **products**(id PK, category_id FK→categories, name, description, price,
  stock_qty, image_filename, is_active, created_at, updated_at)
- **orders**(id PK, user_id FK→users, status ENUM('pending','confirmed','packed',
  'out_for_delivery','delivered','cancelled'), delivery_unit, delivery_notes,
  total_amount, created_at, updated_at)
- **order_items**(id PK, order_id FK→orders, product_id FK→products, quantity,
  unit_price, line_total)

Relationships: users 1─∞ orders; orders 1─∞ order_items; categories 1─∞ products;
products 1─∞ order_items. A formal ERD diagram + `database/init.sql` (schema +
demo data) are deliverables.

## 7. CRUD map (the gradeable workflows)

| Record | Create | Read | Update | Delete | Who |
|--------|--------|------|--------|--------|-----|
| Products | ✓ | ✓ | ✓ | ✓ (soft via is_active) | admin |
| Orders | ✓ (checkout) | ✓ (own / all) | ✓ (status by admin; cancel by owner) | cancel only | resident owns; admin all |
| Categories | ✓ | ✓ | ✓ | ✓ | admin |
| Profile | — | ✓ | ✓ | — | self |

## 8. Email (two required notifications)

- **Welcome email** — sent after successful registration.
- **Order-confirmation email** — sent after a resident places an order (the
  "meaningful application event"). Includes order number, items, total, delivery
  unit.
- *(Bonus, nice for demo:)* status-change email when admin advances an order.
- PHPMailer over authenticated SMTP; credentials in `.env` (git-ignored); mail
  failure is caught and logged — checkout still succeeds, no credential leak.
- Dev: MailHog in Docker (or Mailtrap) as the sandbox.

## 9. Enhancements

1. **Search & filtering** (graded) — keyword + category + price-range filter on
   the catalog. Server validates all filter inputs; results rendered from PDO
   prepared statements.
2. **PDF order receipt** (graded) — resident downloads a PDF invoice for their
   own order (Dompdf). Ownership-checked before generation.
3. **Admin dashboard statistics** (bonus) — accurate counts: total orders,
   revenue, pending deliveries, low-stock products.
4. **Fetch API** — the live-search box queries a JSON endpoint via Fetch and
   updates the product grid without reload. This is the *mechanism* for #1, so
   Fetch is demonstrated without being a separate graded item.

## 10. Security controls (rubric-mapped)

- PDO prepared statements for every query with external values.
- `htmlspecialchars` on all untrusted output in views.
- CSRF token (session-stored, per-session) on every state-changing form + the
  Fetch POSTs; verified server-side.
- POST for all create/update/delete; delete/cancel never via GET.
- Ownership + role check on every protected controller action.
- Upload validation: MIME type (image/jpeg,png,webp) + size cap + server-
  generated random filename. Files live in `public/uploads/` so they can be
  served, but PHP execution is disabled in that folder (`.htaccess` /
  server config) so an uploaded file can never run as code.
- `.env` git-ignored; committed `.env.example` with placeholders only.
- Production: `display_errors=0`, errors logged, friendly error page shown.
- Password hashing via `password_hash`/`password_verify`; `session_regenerate_id`
  on login; session destroyed on logout.

## 11. Project structure (MVC)

```
gatemart/
  public/            # web root: index.php front controller, assets, uploads/
  app/
    controllers/     # request handling, validation flow, authz checks
    models/          # PDO queries (User, Product, Order, Category…)
    views/           # layouts, forms, escaped output (no SQL)
    core/            # Router, Controller base, DB (PDO), Csrf, Mailer, Auth
    helpers/         # small shared functions
  config/            # config bootstrap reading .env
  database/          # init.sql (schema + demo data), ERD
  docker/            # Dockerfile, docker-compose (php, mysql, mailhog)
  docs/              # design, checklist, screenshots
  .env.example
  README.md
```

## 12. Deployment (decided: host-agnostic, target chosen later)

**Decision:** build host-agnostic. Every host-specific value (DB host/name/user/
password, SMTP host/port/user/password/from, app base URL, environment flag)
lives in `.env`, read through `config/`. Nothing host-specific is hardcoded, so
the app runs on any PHP 8.x + MySQL/MariaDB host.

The concrete target (student's cPanel/VPS with real SMTP ▸ recommended;
Railway/Render; or a free PHP host) is chosen before the Module 3 deploy step.
The only host requirement to confirm then: **outbound SMTP must be allowed**, so
the two graded emails can be demonstrated in production. Does not block the
Modules 1–2 build.

## 13a. Resolved during builder check (my calls)

- **Pagination:** the catalog uses simple server-side `LIMIT/OFFSET` pagination
  (works alongside search & filtering). Demo data seeds enough products to make
  it meaningful.
- **Stock behaviour:** `stock_qty` decrements when an order is placed and is
  restored if the order is cancelled. Checkout blocks items that exceed stock.
- **Upload storage:** resolved above — `public/uploads/` with PHP execution
  disabled there.

## 13. Left to the builder

- Exact Bootstrap theme/visual polish (consistent, responsive, accessible).
- Precise validation rules per field (lengths, formats) — follow rubric intent.
- Demo-data volume (enough products to make pagination/search meaningful).
- Final choice of PDF + mail libraries' versions (Dompdf, PHPMailer).
- Seeded admin credentials (documented in README demo-accounts section).
