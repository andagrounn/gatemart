# GateMart — Lot Registry & Closed Community Registration · Design

*Feature design · 2026-12-02 · extends the shipped GateMart app and the
delivery-clusters feature (see sibling design docs).*

## 1. Intent and the why

GateMart should be *this community's* store, not an open storefront. Real
gated communities identify every home by a **lot number** in the form
"Phase 1 Lot 9". This feature makes the lot the backbone of the app:

- Registration is **closed** — you can only create an account against a
  real, unclaimed lot in the community's registry. One lot = one household
  account. Someone outside the community has no lot to claim.
- The lot runs through the **entire process**: profile, checkout delivery,
  order history, receipts, emails, and the delivery clustering.
- Delivery **clustering groups by Phase** (Phase 1 cluster, Phase 2…),
  replacing the previous block-letter grouping.

WhatsApp notifications are explicitly deferred to after the Dec 5 deadline.

## 2. Goals, non-goals, anti-goals

**Goals**
- A **lots registry** (phase + lot number) the admin seeds and manages.
- Registration requires choosing a valid, **unclaimed** lot; the server
  rejects taken, unknown, or inactive lots. One account per lot.
- Lot shown as "Phase N Lot M" everywhere a unit/address appears today.
- Delivery goes to the resident's **own lot** (no free-text address).
- Clustering, board, checkout cards and admin manifest group by **Phase**.
- Admin **Lots page**: see every lot and who has claimed it; add new lots.
- Existing emails over SMTP stay exactly as required by the rubric.

**Non-goals**
- WhatsApp / any non-email channel (deferred).
- Ordering delivery to a *different* lot (neighbour orders) — own-lot only
  for v1; the model leaves room to add it later.
- Multiple residents per lot (one account per lot for now).
- Editing/deleting lots in admin (add + view only this round).

**Anti-goals**
- The registry proves a lot is *real and unclaimed*, not that the person
  truly lives there. True identity proof would need per-lot invite codes or
  admin-created accounts — noted as future hardening, **documented as a
  known limitation**, not silently implied as full verification.
- Don't break the 89 passing tests without updating them to the new model.
- No orphaned "unit" terminology left in the UI.

## 3. Constraints

- Ship by **Dec 5** alongside deploy + video; rubric stack only.
- Build on the existing MVC, CSRF/escaping/ownership, and the delivery-runs
  feature already in place.
- Lot format is fixed: **Phase (integer) + Lot number (integer)**, displayed
  "Phase N Lot M".

## 4. Approaches considered

| Approach | Verdict |
|---|---|
| **A. Lot registry** — admin-seeded list of valid lots; register only against an unclaimed lot; lot is structured (phase+number); clustering by phase | **Chosen** (user-approved). Delivers "closed to the community" and "lot through everything" with one mechanism; adds real admin CRUD (rubric payoff). |
| B. Shared community access code | Rejected — code leaks, no per-lot control, lot stays free-text; doesn't make it the community's. |
| C. Admin approval queue | Rejected — doesn't verify residency, adds moderation, lot handled separately. |

## 5. Domain rules

- A **lot** = `(phase, lot_number)`, unique together, label "Phase N Lot M".
- A resident account references exactly one lot; a lot is claimed by at most
  one account. Admins have no lot.
- **Registration gate:** the chosen lot must exist, be active, and be
  unclaimed at submit time; otherwise a clear error and no account.
- **Cluster = Phase.** Delivery runs group their orders by the delivering
  lot's phase; board/manifest/checkout cards show "Phase N × count".
- **Delivery = own lot.** An order delivers to the ordering resident's lot;
  there is no typed delivery address.
- Legacy NULL-slot orders and the admin (no lot) are handled gracefully
  (admin excluded from resident-only surfaces, as today).

## 5a. Builder-check resolutions (my calls)

- **Neighbour seed order dropped.** The old seed had a resident delivering to
  a neighbour's lot — the new own-lot rule forbids it, so that row is
  retargeted to the resident's own lot. No "deliver elsewhere" affordance in
  v1 (already a non-goal).
- **Migration = greenfield demo reset.** The app isn't deployed and has no
  real residents; the only database is the dev/demo one, recreated from
  `init.sql`. So the rewrite is a clean reset, and old free-text units
  (`A-12`) don't need backfilling into phases/lots. The README note is a
  courtesy for anyone re-importing an old dev DB.
- **"Phase Party" threshold raised to 5+.** Phases are coarser than block
  letters, so a 3-order trigger would fire almost always and stop meaning
  anything; 5+ keeps it a real signal on the board.

## 6. Data model

```sql
CREATE TABLE lots (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  phase       INT UNSIGNED NOT NULL,
  lot_number  INT UNSIGNED NOT NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lot (phase, lot_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- users: replace the free-text unit with a lot reference
ALTER TABLE users
  DROP COLUMN unit_number,
  ADD COLUMN lot_id INT UNSIGNED NULL AFTER role,
  ADD CONSTRAINT fk_users_lot FOREIGN KEY (lot_id) REFERENCES lots(id),
  ADD UNIQUE KEY uq_users_lot (lot_id);   -- one account per lot (NULLs allowed for admins)

-- orders: deliver to a lot instead of a typed unit
ALTER TABLE orders
  DROP COLUMN delivery_unit,
  ADD COLUMN delivery_lot_id INT UNSIGNED NULL AFTER user_id,
  ADD CONSTRAINT fk_orders_lot FOREIGN KEY (delivery_lot_id) REFERENCES lots(id);
```

`database/init.sql` is rewritten: seed the registry (e.g. **Phase 1–3, Lots
1–15 each**), seed ~6 resident accounts across those phases (so the board
shows several phase clusters), and point seeded orders at those lots on
today's runs. The admin account has `lot_id = NULL`. README documents the
migration for existing databases.

A small helper formats labels: `lot_label(phase, number)` → "Phase 1 Lot 9".

## 7. Surfaces

**Registration (`auth/register`)** — replace the free-text unit field with
a single **lot dropdown grouped by phase (optgroups), listing only
unclaimed active lots** ("Phase 1 Lot 9"). No JS needed; server re-validates
the lot is still unclaimed at submit (friendly race-condition message).
Everything else (name/email/phone/password) unchanged.

**Checkout** — remove the "deliver to unit" text input. Show a read-only
line: "Delivering to **Phase 1 Lot 12**" (the resident's lot). Keep delivery
notes and the run slot picker. `Order::create` takes the resident's `lot_id`.

**Delivery board / checkout slot cards** — cluster chips now read
"Phase 1 × 4", the viewer's **own phase** highlighted; "Phase Party 🎉" at
3+. Grouping key changes from block letter to phase.

**Admin → Lots (`/admin/lots`)** — table of every lot grouped by phase,
each showing Unclaimed or the claiming resident's name/email; a form to
**add a lot** (phase + number, CSRF, validated unique). Admin-only.

**Admin manifest / orders list** — "Block" → "Phase"; lot label shown as
"Phase N Lot M".

**Order history, detail, success, PDF receipt, both emails** — every "Unit
…" line becomes "Phase N Lot M"; the run line keeps the phase cluster.

**Nav/dashboard** — admin nav gains "Lots"; dashboard "Next run" card reads
phases.

## 8. Implementation shape (MVC)

- `app/models/Lot.php` — `all()`, `available()` (unclaimed+active, grouped),
  `find()`, `isClaimable(int $id)`, `create()`, `claimedBy()`.
- `app/core/DeliveryRuns.php` — drop `blockFromUnit`; add
  `phaseLabel(int):string`. Cluster key is the order's phase (from the lot).
- `app/models/User.php` — `create()` takes `lot_id`; joins lot for display.
- `app/models/Order.php` — `create(userId, items, lotId, notes, date, slot)`;
  `runClusters`/`boardCounts` group by phase via `orders→lots` join.
- `app/controllers/AuthController.php` — register validates + claims a lot.
- `app/controllers/CheckoutController.php` — own-lot delivery; no unit field.
- `app/controllers/Admin/LotController.php` — list + add.
- Views: `auth/register`, `checkout/*`, `delivery-board/*`, `admin/runs/*`,
  `admin/orders/*`, `orders/*`, `receipt/invoice`, `admin/lots/index`,
  layout nav, dashboard.
- Tests: update `DeliveryRunsTest`, `OrderRunsTest`, `CheckoutSlotTest`,
  `BoardApiTest`, `RunManifestTest`, `User`/auth tests to the lot model; add
  `LotTest` (claimable rules) and a registration-gate test (taken/unknown
  lot rejected).

## 9. Left to the builder

- The community's **real phases and lot counts** — seed sensible demo values
  (Phase 1–3 × 15) and document where to change them; the owner supplies the
  real registry later.
- Exact dropdown copy and the admin Lots page styling (match the theme).
- Whether to show claimed lots greyed-out in the dropdown or omit them
  (builder's call: omit, to keep it short).
- Known-limitation wording in the README (registry ≠ identity proof).
