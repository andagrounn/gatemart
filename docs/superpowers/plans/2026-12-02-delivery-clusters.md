# Delivery Runs & Cluster Board Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Three fixed daily delivery runs (11:00/15:00/18:00) with block-based clustering, a live slot picker at checkout, a gamified Delivery Board, an in-app cart nudge, and admin run manifests.

**Architecture:** Runs are computed, not stored: two new nullable columns on `orders` (`delivery_date`, `delivery_slot`); a run = all orders sharing both; clusters = GROUP BY parsed block letter. All time logic lives in one pure helper (`DeliveryRuns`) taking an injected "now". UI reuses the existing MVC + Fetch patterns and brand theme.

**Tech Stack:** Existing GateMart stack (PHP 8 MVC, PDO/MariaDB, Bootstrap 5 + custom theme, vanilla JS Fetch, PHPUnit).

**Spec:** `docs/superpowers/specs/2026-12-02-delivery-clusters-design.md`

## Global Constraints

- Slots exactly `'11:00'`, `'15:00'`, `'18:00'`; cutoff **60 min** before each; after the last cutoff the open set is tomorrow's three slots.
- Block = leading letters of `delivery_unit`, uppercased (`preg_match('/^([A-Za-z]+)/')`); no match → `'?'` (displayed "Other").
- Board/API expose **counts and blocks only** — never names, units, or order contents.
- Legacy orders (NULL slot) excluded from board counts; shown as "—"/"Unscheduled".
- Existing rules hold: CSRF on POSTs, `e()` on output, ownership checks, prepared statements, suite stays green (68 tests before this work).
- Commits authored by the student only, no AI trailer.

## Review Focus

- **Checkout at the cutoff boundary** — order submitted at exactly cutoff or with a slot that closed mid-checkout → rejected with friendly error, cart intact, no order row. (Task 3)
- **Clock rollover after 17:00** — open set becomes tomorrow's slots; checkout stores tomorrow's `delivery_date`, not today's. (Task 1, Task 3)
- **Unit formats in the wild** — `c07`, `AB-3`, `12` (no letter), empty → block parse never fatals, clusters stay sane. (Task 1)
- **Forged slot values** — POSTing `delivery_slot=“23:00”` or a closed slot → validation error, no order. (Task 3)
- **Board data leak** — `/api/delivery-board` JSON contains only slot/date/blocks/counts/open flags. (Task 4)

---

### Task 1: DeliveryRuns domain helper

**Files:**
- Create: `app/core/DeliveryRuns.php`
- Test: `tests/DeliveryRunsTest.php`

**Interfaces:**
- Produces: `DeliveryRuns::SLOTS = ['11:00','15:00','18:00']`; `CUTOFF_MINUTES = 60`;
  `openRuns(\DateTimeImmutable $now): array` → list of `['date'=>'Y-m-d','slot'=>string,'closes_at'=>\DateTimeImmutable]`;
  `isOpen(string $date, string $slot, \DateTimeImmutable $now): bool`;
  `nextOpenRun(\DateTimeImmutable $now): array`;
  `blockFromUnit(?string $unit): string`;
  `slotLabel(string $slot): string` ('11:00'→'11:00 am', '15:00'→'3:00 pm', '18:00'→'6:00 pm');
  `minutesUntilCutoff(array $run, \DateTimeImmutable $now): int`.

- [ ] **Step 1: Write failing tests** `DeliveryRunsTest`: `testMorningOffersAllThreeToday` (09:00 → 3 today), `testElevenFifteenOffersAfternoonOnly` (11:15 → 15:00+18:00 today), `testExactlyAtCutoffIsClosed` (10:00:00 → 11:00 closed), `testAfterFinalCutoffRollsToTomorrow` (17:01 → 3 slots dated tomorrow), `testNextOpenRunPicksEarliest`, `testBlockFromUnitParsing` (`A-12`→A, `c07`→C, `AB-3`→AB, `12`→`?`, ``→`?`, null→`?`), `testSlotLabels`.
- [ ] **Step 2: Run** `./vendor/bin/phpunit tests/DeliveryRunsTest.php` → FAIL (class missing).
- [ ] **Step 3: Implement** `DeliveryRuns` (pure static methods, all time from the `$now` argument, `America/Jamaica`-agnostic — uses `$now`'s timezone).
- [ ] **Step 4: Run** → PASS; full suite green.
- [ ] **Step 5: Commit** `feat: delivery run time slots and block clustering rules`.

---

### Task 2: Schema + Order model run support

**Files:**
- Modify: `database/init.sql` (columns + seeded slots), `app/models/Order.php`
- Test: `tests/OrderRunsTest.php`

**Interfaces:**
- Produces: `orders.delivery_date DATE NULL`, `orders.delivery_slot ENUM('11:00','15:00','18:00') NULL`;
  `Order::create(int $userId, array $cartItems, string $unit, ?string $notes, ?string $deliveryDate = null, ?string $deliverySlot = null): int`;
  `Order::runClusters(string $date, string $slot): array` → `['blocks'=>[block=>[orders...]], 'total'=>int]` (admin manifest: includes name/unit/status/total per order);
  `Order::boardCounts(string $date): array` → `[slot => ['total'=>int, 'blocks'=>[block=>count]]]` for all three slots.
- Consumes: Task 1 nothing directly (pure SQL), but seeds use valid slot values.

- [ ] **Step 1:** Apply `ALTER TABLE orders ADD COLUMN delivery_date DATE NULL AFTER delivery_notes, ADD COLUMN delivery_slot ENUM('11:00','15:00','18:00') NULL AFTER delivery_date;` to the running compose DB; update `database/init.sql` schema and give the 3 seeded orders slots (`CURDATE()` 15:00 ×2 blocks, 18:00 ×1).
- [ ] **Step 2: Write failing tests** `OrderRunsTest`: `testCreateStoresRun`, `testRunClustersGroupsByBlock` (create 2 orders unit A-*, 1 unit C-* same slot → blocks A:2, C:1), `testBoardCountsExcludesNullSlots`, `testBoardCountsExcludesCancelled`.
- [ ] **Step 3: Run** → FAIL (methods missing / columns unused).
- [ ] **Step 4: Implement** model changes (prepared statements; `boardCounts` filters `status <> 'cancelled'` and joins users for unit parsing in SQL via `delivery_unit` on orders — block parsed in PHP with `DeliveryRuns::blockFromUnit`).
- [ ] **Step 5: Run** → PASS; full suite green.
- [ ] **Step 6: Commit** `feat: orders carry delivery run; cluster and board queries`.

---

### Task 3: Checkout slot picker + validation + order surfaces

**Files:**
- Create: `app/views/checkout/_slots.php`
- Modify: `app/controllers/CheckoutController.php`, `app/views/checkout/index.php`, `app/views/checkout/success.php`, `app/views/orders/show.php`, `app/views/orders/index.php`, `app/views/receipt/invoice.php`
- Test: `tests/CheckoutSlotTest.php`

**Interfaces:**
- Consumes: `DeliveryRuns::openRuns/isOpen/nextOpenRun/slotLabel`, `Order::boardCounts`, extended `Order::create`.
- Produces: checkout POST accepts `delivery_date` + `delivery_slot`; invalid/closed → re-render with error, no order.

- [ ] **Step 1: Write failing tests** `CheckoutSlotTest` (HTTP-level against the app like SearchApiTest, with setUp skip-if-down): `testCheckoutRejectsClosedSlot` (POST a slot date in the past → error, order count unchanged), `testCheckoutRejectsUnknownSlot` (`delivery_slot=23:00`), `testCheckoutStoresChosenRun` (valid open slot → order row has it).
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** controller: `show()` passes `openRuns` + `boardCounts` + viewer block; `place()` validates `(date,slot)` ∈ openRuns via `DeliveryRuns::isOpen` before `Order::create`. Build `_slots.php`: three radio cards (time label, closes-in, total count, "N from Block X", closed state), default checked = next open run.
- [ ] **Step 4:** Add run line to success page, order history/detail, PDF invoice, and confirmation email body ("Delivery run: {date-relative} {slotLabel}").
- [ ] **Step 5: Run** phpunit → PASS; manual curl: closed-slot POST rejected; browser screenshot of picker.
- [ ] **Step 6: Commit** `feat: choose a delivery run at checkout with live cluster counts`.

---

### Task 4: Delivery Board page + API + polling JS

**Files:**
- Create: `app/controllers/DeliveryBoardController.php`, `app/views/delivery-board/index.php`, `public/assets/js/board.js`
- Modify: `public/index.php` (routes), `app/views/layouts/main.php` (nav link for residents)
- Test: `tests/BoardApiTest.php`

**Interfaces:**
- Produces: `GET /delivery-board` (requireLogin) renders board; `GET /api/delivery-board` (requireLogin) → `{date, now, runs:[{slot,label,open,closes_in_minutes,total,blocks:[{block,count,party}]}], viewer_block}`.
- Consumes: `DeliveryRuns`, `Order::boardCounts`.

- [ ] **Step 1: Write failing tests** `BoardApiTest` (HTTP, auth via login cookie jar helper): `testBoardRequiresLogin` (anon → redirect), `testBoardJsonShape` (keys present; each block entry has only `block`,`count`,`party`), `testNoPrivateDataInPayload` (response contains no seeded names/emails/unit numbers beyond block letters).
- [ ] **Step 2: Run** → FAIL (404).
- [ ] **Step 3: Implement** controller (page + JSON; `party` = count ≥ 3), board view: countdown header, three `gm-panel` columns (gold/green/peach), OPEN/CLOSED chips, block chips with counts, viewer's block highlighted, "Block Party! 🎉" badge; `board.js`: 30 s Fetch poll re-rendering counts + 1 s countdown tick.
- [ ] **Step 4:** Nav: "Delivery Board" link for logged-in residents; route registration.
- [ ] **Step 5: Run** phpunit → PASS; screenshot board as resident.
- [ ] **Step 6: Commit** `feat: gamified delivery board with live block clusters`.

---

### Task 5: Cart nudge banner

**Files:**
- Create: `app/views/partials/nudge.php`
- Modify: `app/views/layouts/main.php`
- Test: `tests/NudgeTest.php`

**Interfaces:**
- Consumes: `Cart::count()`, `DeliveryRuns::nextOpenRun/minutesUntilCutoff/slotLabel`, `Auth`.
- Produces: banner for logged-in non-admin with cart items: "Check out in **Xm** to make the {label} run" → /checkout; after 17:00 wording: "Order now for tomorrow's 11:00 am run."; session-dismissible (`_nudge_dismissed` flag, X button posts nothing — plain link with `?dismiss_nudge=1` handled in layout bootstrap… keep GET-safe: dismissal is cosmetic, not state-changing).
- [ ] **Step 1: Write failing test** `NudgeTest` (HTTP): `testNudgeShownWithCart` (login, add to cart, GET /products → banner text present), `testNudgeHiddenWithEmptyCart`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** partial + include in layout.
- [ ] **Step 4: Run** → PASS; screenshot with cart.
- [ ] **Step 5: Commit** `feat: cart nudge banner with run cutoff countdown`.

---

### Task 6: Admin run manifest + order list columns

**Files:**
- Create: `app/controllers/Admin/RunController.php`, `app/views/admin/runs/index.php`
- Modify: `public/index.php`, `app/views/admin/orders/index.php` (run column), `app/views/admin/dashboard.php` (next-run card), `app/views/layouts/main.php` (admin nav link)
- Test: `tests/RunManifestTest.php`

**Interfaces:**
- Produces: `GET /admin/runs?date=Y-m-d&slot=15:00` (requireAdmin) → orders grouped by block (name, unit, items, status, total per order; per-block subtotals); defaults to next open run.
- Consumes: `Order::runClusters`, `DeliveryRuns`.

- [ ] **Step 1: Write failing tests** `RunManifestTest` (HTTP): `testManifestRequiresAdmin` (resident → 403), `testManifestGroupsByBlock` (seeded orders appear under their blocks).
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** controller + print-friendly view; admin orders list gains "Run" column; dashboard card "Next run: {label} — N orders in M blocks" linking to manifest.
- [ ] **Step 4: Run** → PASS; screenshot manifest.
- [ ] **Step 5: Commit** `feat: admin delivery run manifest grouped by block`.

---

### Task 7: Docs + final verification

**Files:**
- Modify: `README.md` (feature blurb, ALTER note for existing DBs), `docs/FEATURE_CHECKLIST.md` (new rows)

- [ ] **Step 1:** Update docs; note board/nudge/manifest in checklist as extra enhancement.
- [ ] **Step 2:** Full suite + browser pass: checkout→board→manifest flow as resident+admin; confirm counts move live.
- [ ] **Step 3: Commit** `docs: delivery runs feature notes`.

---

## Self-Review

**1. Spec coverage** — Domain rules §5 (T1); schema §6 (T2); checkout cards+validation §7 (T3); board+API+poll §7 (T4); nudge §7 (T5); manifest+dashboard §7 (T6); email/receipt lines §7 (T3); docs (T7). Non-goals respected (no email nudge, no runs table). ✓
**2. Step scan** — each step names tests/signatures/files; bodies left to builder. ✓
**3. Type consistency** — `openRuns()` run array consumed by T3/T5 via `minutesUntilCutoff(array $run,…)`; `boardCounts(date)` shape `[slot=>['total','blocks']]` used in T3 cards and T4 JSON; `runClusters(date,slot)` only in T6. ✓
**4. Review Focus** — cutoff boundary (T1 `testExactlyAtCutoffIsClosed`, T3 closed-slot), rollover (T1, T3 stores date), unit formats (T1 parsing test), forged slot (T3 unknown-slot), board leak (T4 privacy test). ✓
**5. Proportion** — 7 tasks, plan ≪ code. ✓
