# GateMart — Delivery Runs & Cluster Board · Design Document

*Feature design · 2026-12-02 · extends the shipped GateMart app
(see 2026-12-02-gatemart-design.md)*

## 1. Intent and the why

Deliveries today are ad-hoc: staff fulfil orders one by one. The community's
layout makes batching natural — units share blocks (`A-12` → Block A), so one
trip can serve a whole block. This feature groups orders into **three fixed
daily delivery runs (11:00, 15:00, 18:00)** and clusters each run's orders by
block for street-by-street delivery.

The second intent is **demand-shaping through social proof**: residents choose
their run at checkout and *see live how many neighbours are already on it*.
A gamified **Delivery Board** shows today's runs filling up block by block,
and an in-app nudge pushes cart-holders to check out before the next cutoff.
Watching "Block A — 4 neighbours in" climb is the growth loop: the user's
words — "the live counts is the whole point."

## 2. Goals, non-goals, anti-goals

**Goals**
- Resident picks one of the open runs at checkout (slot cards with live
  per-run + per-their-block counts). Default selection = next open run.
- Orders carry `delivery_date` + `delivery_slot`; a *run* is the set of
  orders sharing both. Clusters inside a run = orders grouped by block.
- **Delivery Board** page: today's three runs as columns, countdown to the
  next cutoff, block-cluster chips with live order counts, playful styling
  consistent with the new brand theme; counts refresh via Fetch polling.
- **In-app cart nudge**: site-wide banner for logged-in residents with a
  non-empty cart — "Check out in 42 min to make the 3:00 pm run" linking to
  checkout.
- **Admin run manifest**: for a chosen date+slot, orders grouped by block —
  the staff's delivery sheet. Admin order list gains run columns/filter.
- Run slot shown on: checkout summary, success page, My Orders, order detail,
  admin order views, confirmation email, PDF receipt.

**Non-goals**
- No email nudges to cart-holders (session carts can't be queried server-side;
  needs persistent carts — explicitly deferred post-submission).
- No run lifecycle records (lock/dispatch/split) — Option B, deliberately
  rejected for the deadline; schema leaves room for it.
- No capacity limits per run, no delivery-person assignment, no push/SMS.

**Anti-goals**
- The board must never leak private data: block + count only, never names,
  addresses, or order contents.
- No blocking cron/scheduler dependency — everything derives from the server
  clock at request time.
- Don't break the existing checkout flow or any of the 68 passing tests.

## 3. Constraints

- Ship by **Dec 5** alongside existing submission work; rubric stack only
  (PHP 8 / PDO / Bootstrap / vanilla JS Fetch).
- Existing MVC patterns, CSRF/escaping/ownership rules apply unchanged.
- Blocks come **only** from parsing `delivery_unit`; no new address data.

## 4. Approaches considered

| Approach | Verdict |
|---|---|
| **A. Computed runs** — `delivery_date` + `delivery_slot` columns on `orders`; runs/clusters are GROUP BY queries; cutoffs are clock math | **Chosen** (user-approved): no new tables or lifecycle, demos identically, ships by deadline |
| B. `delivery_runs` table with open/locked/out/done lifecycle, orders FK | Rejected for now — adds CRUD, seeding and edge cases the demo never shows; layerable later without rework |
| Email nudges to cart-holders | Deferred — requires DB-persisted carts; in-app nudge covers the loop today |

## 5. Domain rules (the algorithm)

- **Slots:** `'11:00'`, `'15:00'`, `'18:00'` (stored as ENUM; displayed as
  11:00 am / 3:00 pm / 6:00 pm — final run of the day).
- **Cutoff:** a run closes to new orders **60 minutes** before its time.
- **Open runs at any moment:** today's slots whose cutoff hasn't passed; if
  none remain (after 17:00), tomorrow's three slots. Checkout always offers
  the open set, defaulting to the earliest.
- **Block parsing:** leading letters of `delivery_unit`, uppercased —
  `preg_match('/^([A-Za-z]+)/')`; `A-12` → `A`, `c07` → `C`; no letter match
  → cluster `"?"` shown as "Other". Parsing lives in one helper used
  everywhere.
- **Cluster:** within a (date, slot): orders grouped by block, blocks sorted
  alphabetically, each with order count; board shows per-block counts and a
  run total.
- **Legacy orders** (pre-feature, slot NULL): display "—", excluded from
  board counts; admin manifest lists them under "Unscheduled".

## 5a. Builder-check resolutions (made during review)

- **Board rollover:** the board always shows the same open set as checkout —
  after the 17:00 final cutoff it displays tomorrow's three runs (header notes
  "today's deliveries are done"). One rule everywhere; evening demos stay live.
- **Timezone:** `APP_TIMEZONE` env (default `America/Jamaica`) applied at
  bootstrap via `date_default_timezone_set` — PHP's UTC default would shift
  every cutoff by 5 h.
- **Personalization unit:** board highlight + checkout "N from Block X" use
  the resident's profile `unit_number`; the order clusters by the unit typed
  at checkout (the real delivery location). Divergence accepted as an edge.
- Cutoff boundary rule: at exactly T-60 the run is **closed** (`now >= cutoff`).
- Emails/PDF print the actual run date, never "Today".
- Extra seeded orders across 3+ blocks so the demo board looks alive.

## 6. Data model change

```sql
ALTER TABLE orders
  ADD COLUMN delivery_date DATE NULL AFTER delivery_notes,
  ADD COLUMN delivery_slot ENUM('11:00','15:00','18:00') NULL AFTER delivery_date;
```
- Nullable: legacy rows stay valid; new checkouts always set both.
- `database/init.sql` updated (schema + seeded orders get realistic slots);
  running environments apply the ALTER manually (documented in README).

## 7. Surfaces

**Checkout (resident)** — above delivery details: three slot cards (radio
behaviour). Each card: time label, "closes in Xm" or "closed", run total
count, and "N from Block X" personalised via the resident's unit. Closed
slots disabled. Server re-validates chosen slot is still open at submit
(reject with friendly error if the cutoff passed mid-checkout).

**Delivery Board** (`/delivery-board`, logged-in) — hero-style header with
live countdown to next cutoff; three run columns (gold/green/peach panels
matching the theme); each column: slot time, OPEN/CLOSED chip, total orders,
block chips ("Block A × 4") sized/ordered by count; the viewer's own block
highlighted ("your block"); ≥5 orders in a block shows a "Block Party!"
badge. Data endpoint `GET /api/delivery-board` returns JSON; page polls via
Fetch every 30 s (reuses the project's Fetch pattern). Nav link for
residents.

**Cart nudge** — in the shared layout for logged-in residents with
`Cart::count() > 0`, a dismissible banner: "🛒 Check out in **42 min** to
make today's **3:00 pm** run → Checkout". Countdown rendered server-side,
ticked client-side; after last cutoff: "Order now for tomorrow's 11:00 am
run."

**Admin** — orders list: run column + date/slot filter. New **Run manifest**
view (`/admin/runs`): pick date + slot → orders grouped by block with unit,
name, items count, status, total; print-friendly. Link from dashboard
("Next run: 3:00 pm — 7 orders in 3 blocks").

**Emails/receipt** — confirmation email and PDF receipt gain one line:
"Delivery run: Today 3:00 pm (Block A cluster)".

## 8. Implementation shape (MVC)

- `app/core/DeliveryRuns.php` — pure domain helper, fully unit-testable with
  injected "now": `slots()`, `cutoffMinutes`, `openRuns(DateTimeImmutable $now): array`,
  `isOpen(date, slot, now): bool`, `nextOpenRun(now)`, `blockFromUnit(string): string`,
  label formatting.
- `app/models/Order.php` — `create()` gains date+slot params;
  `runClusters(date, slot)`, `boardCounts(date)` (today's per-slot per-block
  counts), run filters in `all()`.
- `app/controllers/DeliveryBoardController.php` — page + JSON endpoint.
- `app/controllers/CheckoutController.php` — slot cards data, server-side
  slot validation.
- `app/controllers/Admin/RunController.php` — manifest.
- Views: `delivery-board/index.php`, `admin/runs/index.php`, checkout
  partial `checkout/_slots.php`, layout banner partial `partials/nudge.php`.
- JS: `public/assets/js/board.js` (poll + countdown), small countdown hook in
  the nudge.

Testing: TDD on `DeliveryRuns` (clock edge cases: exactly at cutoff, after
17:00 rollover to tomorrow, midnight), `Order::runClusters`/`boardCounts`
(grouping, legacy NULL exclusion), checkout slot validation (closed slot
rejected). UI verified over HTTP + screenshots as before.

## 9. Left to the builder

- Exact board/card markup and micro-copy; "Block Party!" badge visual.
- Poll interval fine-tuning; countdown formatting.
- Seeded demo slots for the three sample orders (pick values that make the
  board look alive at demo time, e.g. all on today's 15:00/18:00).
- Whether the board teaser appears on the home page (nice-to-have if time).
