# Lot Registry & Closed Registration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace free-text "unit" with a structured lot registry (phase + lot number), gate registration on claiming a real unclaimed lot, deliver to the resident's own lot, and cluster deliveries by Phase.

**Architecture:** A new `lots` table is the registry; `users.lot_id` and `orders.delivery_lot_id` reference it (free-text unit/delivery_unit columns dropped). The column rename is atomic, so Task 1 is a coordinated refactor that updates the model layer plus registration and checkout together and leaves the suite green; later tasks add the phase-labeled surfaces, the admin Lots page, and relabelling.

**Tech Stack:** Existing GateMart stack (PHP 8 MVC, PDO/MariaDB, Bootstrap + theme, vanilla JS Fetch, PHPUnit).

**Spec:** `docs/superpowers/specs/2026-12-02-lot-registry-design.md`

## Global Constraints

- Lot = `(phase INT, lot_number INT)`, unique together, label **"Phase N Lot M"** via one helper `lot_label(int $phase, int $number): string`.
- One account per lot (`UNIQUE users.lot_id`, NULLs allowed for admins); a resident has a lot, an admin has `lot_id = NULL`.
- Registration must reject lots that are taken, unknown, or inactive — server-side, at submit.
- Delivery is **own-lot only** (no typed address); `Order::create` takes the resident's `lot_id`.
- Cluster key is **phase**; "Phase Party 🎉" triggers at **5+**; viewer's own phase highlighted.
- Existing rules hold: CSRF on POSTs, `e()` on output, ownership checks, prepared statements, production-safe errors. The two SMTP emails stay. Commits authored by the student only, no AI trailer.
- `database/init.sql` is a clean demo reset: seed Phase 1–3 × Lots 1–15, ~6 residents across phases, orders on today's runs; admin has no lot.

## Review Focus

- **Lot claim race / forged taken lot** — two submits for one lot, or a POSTed `lot_id` already claimed → second rejected, no duplicate account. (Task 1)
- **Unknown/inactive lot_id forged at registration** → rejected, no account. (Task 1)
- **Lot-less user (admin) reaches checkout** → blocked gracefully, no order, no crash. (Task 1)
- **Admin adds a duplicate (phase, lot)** → rejected, no duplicate row. (Task 3)
- **Board/manifest privacy** — board JSON/anon exposes phase numbers + counts only, never names or lot labels. (Task 2)

---

### Task 1: Lots registry, lot-based models, closed registration & own-lot checkout

**Files:**
- Create: `app/models/Lot.php`, `tests/LotTest.php`, `tests/RegistrationGateTest.php`
- Modify: `database/init.sql`, `app/core/DeliveryRuns.php`, `app/helpers/functions.php`, `app/models/User.php`, `app/models/Order.php`, `app/core/Auth.php`, `app/controllers/AuthController.php`, `app/controllers/CheckoutController.php`, `app/views/auth/register.php`, `app/views/checkout/index.php`, `app/views/checkout/_slots.php`
- Modify tests: `tests/SchemaTest.php`, `tests/DeliveryRunsTest.php`, `tests/OrderRunsTest.php`, `tests/CheckoutSlotTest.php`, `tests/AuthTest.php`

**Interfaces:**
- Produces: `Lot::available(): array` (unclaimed + active, grouped by phase for optgroups); `Lot::find(int $id): ?array`; `Lot::isClaimable(int $id): bool`; `Lot::create(int $phase, int $lotNumber): int`; `Lot::all(): array` (every lot + claiming user name/email or null); `lot_label(int $phase, int $number): string`.
- `DeliveryRuns::phaseLabel(int $phase): string` ("Phase 1"); `blockFromUnit` removed.
- `User::create(array $data): int` with `lot_id` (no `unit_number`); user rows expose `phase`, `lot_number` via a lot join for display.
- `Order::create(int $userId, array $cartItems, int $lotId, ?string $notes, ?string $deliveryDate, ?string $deliverySlot): int`; `runClusters(date, slot)` and `boardCounts(date)` group by the delivering lot's **phase** (via `orders→lots` join).

- [ ] **Step 1: Write failing tests** — `LotTest`: `testAvailableExcludesClaimedAndInactive`, `testIsClaimableFalseForTakenLot`, `testCreateAddsLot`. `RegistrationGateTest` (HTTP): `testRejectsTakenLot` (POST a claimed lot_id → no new account), `testRejectsUnknownLot` (`lot_id=999999`), `testAcceptsUnclaimedLot` (valid → account created, lot now claimed). Update `SchemaTest::testCoreTablesExist` to include `lots`.
- [ ] **Step 2: Run** `./vendor/bin/phpunit tests/LotTest.php tests/RegistrationGateTest.php tests/SchemaTest.php` → FAIL.
- [ ] **Step 3: Rewrite `database/init.sql`** — add `lots` table (spec §6), change `users` (`lot_id` FK + unique, drop `unit_number`), change `orders` (`delivery_lot_id` FK, drop `delivery_unit`); seed registry (Phase 1–3 × Lots 1–15), ~6 residents across phases with claimed lots, admin `lot_id` NULL, orders pointing at claimed lots on today's runs. Load into the compose DB.
- [ ] **Step 4: Implement** `Lot` model, `lot_label()`, `DeliveryRuns::phaseLabel()` (remove `blockFromUnit`), `User::create`/display join, `Order::create`/`runClusters`/`boardCounts` (phase join), `Auth::attempt` snapshot (store `lot_id`,`phase`,`lot_number` instead of `unit_number`).
- [ ] **Step 5: Implement closed registration** — `AuthController::register` validates the selected `lot_id` via `Lot::isClaimable` (reject taken/unknown/inactive with a clear error), creates the user with it; `register.php` replaces the unit field with a **phase-grouped optgroup dropdown of `Lot::available()`**.
- [ ] **Step 6: Implement own-lot checkout** — `CheckoutController` uses `Auth::user()['lot_id']`; if null (admin/lot-less), flash + redirect away (no order); `checkout/index.php` removes the unit input and shows "Delivering to **{lot_label}**"; `_slots.php` personalises by the viewer's phase.
- [ ] **Step 7: Update** `DeliveryRunsTest` (block→phaseLabel), `OrderRunsTest` (use lot_ids, assert phase grouping), `CheckoutSlotTest` (own-lot, no unit field), `AuthTest` (session shape).
- [ ] **Step 8: Run** full suite → PASS; manual: register claims a lot, checkout delivers to own lot, board clusters by phase.
- [ ] **Step 9: Commit** `feat: lot registry, closed registration and own-lot checkout`.

---

### Task 2: Phase-labeled delivery surfaces

**Files:**
- Modify: `app/views/delivery-board/index.php`, `public/assets/js/board.js`, `app/controllers/DeliveryBoardController.php`, `app/views/admin/runs/index.php`, `app/views/admin/orders/index.php`, `app/views/admin/dashboard.php`
- Modify tests: `tests/BoardApiTest.php`, `tests/RunManifestTest.php`

**Interfaces:**
- Consumes: `Order::boardCounts`/`runClusters` (phase-keyed, Task 1), `DeliveryRuns::phaseLabel`.
- Produces: `/api/delivery-board` JSON `runs[].phases[] = {phase, count, party}` (`party` = count ≥ 5); `viewer_phase` field.

- [ ] **Step 1: Update failing tests** — `BoardApiTest`: keys become `phases`/`{phase,count,party}` + `viewer_phase`; `testNoPrivateDataInPayload` asserts no names/lot labels (phase numbers only). `RunManifestTest`: assert "Phase 1"/"Phase 1 Lot 9" grouping instead of blocks.
- [ ] **Step 2: Run** those tests → FAIL.
- [ ] **Step 3: Implement** board controller payload (phase chips, `party` ≥ 5, `viewer_phase`), board view + `board.js` chip rendering ("Phase 1 × 4", own-phase highlight, "Phase Party 🎉"), manifest/orders-list/dashboard "Block"→"Phase" and lot labels.
- [ ] **Step 4: Run** phpunit → PASS; screenshot board + manifest.
- [ ] **Step 5: Commit** `feat: phase-based delivery board, manifest and dashboard`.

---

### Task 3: Admin Lots page

**Files:**
- Create: `app/controllers/Admin/LotController.php`, `app/views/admin/lots/index.php`, `tests/LotManageTest.php`
- Modify: `public/index.php`, `app/views/layouts/main.php`

**Interfaces:**
- Consumes: `Lot::all()`, `Lot::create()`, `Auth::requireAdmin()`.
- Produces: `GET /admin/lots` (list grouped by phase + claimed-by), `POST /admin/lots` (add a lot).

- [ ] **Step 1: Write failing tests** — `LotManageTest` (HTTP): `testLotsRequiresAdmin` (resident → 403), `testAddLotCreatesRow`, `testAddDuplicateLotRejected` (existing phase+lot → error, no dup).
- [ ] **Step 2: Run** → FAIL (404).
- [ ] **Step 3: Implement** `LotController` (list + add, `requireAdmin`, CSRF, reject duplicate via unique-key catch or pre-check), `admin/lots/index.php` (phase-grouped table, claimed/unclaimed, add form), routes, admin nav link.
- [ ] **Step 4: Run** → PASS; screenshot Lots page.
- [ ] **Step 5: Commit** `feat: admin lot registry management page`.

---

### Task 4: Remaining relabels, docs & final verification

**Files:**
- Modify: `app/views/orders/index.php`, `app/views/orders/show.php`, `app/views/checkout/success.php`, `app/views/receipt/invoice.php`, `app/controllers/CheckoutController.php` (email body), `app/controllers/Admin/OrderController.php` (status email), `README.md`, `docs/FEATURE_CHECKLIST.md`

**Interfaces:** Consumes `lot_label` / joined phase+lot on orders.

- [ ] **Step 1:** Replace every remaining "Unit …" with "Phase N Lot M" in order history, detail, success, PDF receipt, and both email bodies.
- [ ] **Step 2:** README — document the lot model, the greenfield-reset migration note, demo accounts (now lot-based), and the known limitation (registry ≠ identity proof); add rows to FEATURE_CHECKLIST.
- [ ] **Step 3: Run** full suite → PASS; browser pass: register → checkout → board → manifest → admin lots as resident + admin.
- [ ] **Step 4: Commit** `docs: lot registry notes; relabel unit → lot across surfaces`.

---

## Self-Review

**1. Spec coverage** — registry+schema §6 (T1); closed registration §5/§7 (T1); own-lot checkout §7 (T1); phase clustering §5 + surfaces §7 (T1 logic, T2 display); admin Lots §7 (T3); relabels + emails + README limitation §2/§7 (T4); WhatsApp non-goal (untouched). ✓
**2. Step scan** — each step names tests/signatures/files; no bodies except where schema is fixed. ✓
**3. Type consistency** — `Lot::available/find/isClaimable/create/all`, `lot_label(phase,number)`, `phaseLabel(phase)`, `Order::create(...,lotId,...)`, `boardCounts`→phase keys used identically across T1–T4. ✓
**4. Review Focus** — claim race/forged-taken + unknown/inactive (T1 RegistrationGateTest), lot-less checkout (T1 step 6), duplicate admin lot (T3), board privacy (T2). ✓
**5. Proportion** — 4 tasks, plan ≪ code; T1 is one atomic refactor by necessity (column rename touches all callers). ✓
