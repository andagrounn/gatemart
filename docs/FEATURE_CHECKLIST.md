# CS334 Project Completion Checklist — GateMart

| Deliverable | Status | Where |
|---|---|---|
| Problem, users and workflows defined | ✅ | README.md, docs/superpowers/specs/ design doc |
| Responsive Bootstrap interface | ✅ | `app/views/layouts/main.php` + all views (navbar collapses, grids stack) |
| PHP fundamentals and reusable views | ✅ | loops/conditionals in all views; shared `layouts/main.php`, `catalog/_card.php`, `admin/products/_form.php`, `orders/_status.php` |
| Server-side validation and feedback | ✅ | `app/core/Validator.php`; inline Bootstrap `invalid-feedback` in all forms; values preserved via `old()` |
| ERD and SQL initialization file | ✅ | `database/erd.md` (Mermaid), `database/init.sql` (schema + demo data) |
| PDO prepared statements and CRUD | ✅ | all queries in `app/models/*` + `app/core/Model.php`; products full CRUD, orders create/read/update/cancel |
| Registration, login and logout | ✅ | `AuthController`; `password_hash`/`password_verify`; `session_regenerate_id` on login |
| User ownership and admin access enforced | ✅ | `Order::findForUser()` + `Auth::requireAdmin()` on every protected action; URL tampering → 403 |
| CSRF, output escaping, secure state changes | ✅ | `app/core/Csrf.php` on every POST; `e()` on all output; mutations are POST-only (GET → 405) |
| Safe file/image upload | ✅ | `app/core/Upload.php` — MIME sniffed, 2 MB cap, random server filename; `public/uploads/.htaccess` blocks PHP |
| Registration email | ✅ | welcome email in `AuthController::register` (PHPMailer SMTP) |
| Application-event email | ✅ | order confirmation in `CheckoutController`; status updates in `Admin\OrderController` |
| Enhancement 1 — Search & filtering (+ Fetch + pagination) | ✅ | `/api/products` + `public/assets/js/search.js` |
| Enhancement 2 — PDF receipt | ✅ | `ReceiptController` + Dompdf, ownership-checked |
| Bonus enhancement — Dashboard statistics | ✅ | `Admin\DashboardController` (orders, revenue, pending, low stock) |
| Extra feature — Delivery run clustering | ✅ | `app/core/DeliveryRuns.php` (slot/cutoff/phase rules, unit-tested), checkout slot picker (`checkout/_slots.php`), gamified board (`DeliveryBoardController` + `board.js`), cart nudge (`partials/nudge.php`), admin manifest (`Admin\RunController`) |
| Extra feature — Closed community & lot registry | ✅ | `lots` table + `App\Models\Lot`; gated registration (`AuthController::register` + `Lot::isClaimable`); own-lot checkout; lot flows through all order surfaces; admin registry (`Admin\LotController`, `/admin/lots`); clustering by Phase |
| GitHub repository and contribution record | ✅ | steady commit history; docs/CONTRIBUTIONS.md |
| README, .env, attribution and AI declaration | ✅ | README.md, .env.example (placeholders only), docs/AI_USE_DECLARATION.md |
| Live HTTPS deployment | ⬜ | pending — host-agnostic via .env; see README deployment notes |
| Video and presentation | ⬜ | to be recorded before submission |
