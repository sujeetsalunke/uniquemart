# Phase 6: Advanced Business Analytics, Global Intelligence, Audit Governance & Go-Live Plan

## 1. Objective
Deliver a **production-grade, 10/10 Phase 6** (Analytics, Global Search/Alerts, Audit Governance, and Go-Live Operations) with zero placeholder metrics, zero dead buttons, strict `company_id` multi-tenant isolation, and enforced RBAC authorization.

---

## 2. Architecture & 5 Core Pillars

### Pillar 1 — Executive Reports & Analytics Hub (`/reports`)
- **Service:** `App\Services\ReportService` (pure query & aggregation layer, strictly scoped by `company_id`, date range `from`..`to`, and optional `owner_id`).
- **Controller:** `App\Http\Controllers\ReportController` (`index`, `export`), guarded via `$this->ensureRoles(['super_admin', 'admin', 'sales_manager', 'accountant'])`.
- **5 Real-Data Report Tabs:**
  1. **Sales & Revenue Funnel:** Leads → Qualified → Quoted → Won → Confirmed Orders → Collected Revenue, conversion rates, monthly trend, top customers.
  2. **Lead Source & Team Performance:** Per-source and per-owner (sales/telecaller) lead volume, won count, conversion %, and follow-up completion metrics.
  3. **Outstanding Receivables & Aging:** Orders with `balance_amount > 0` bucketed into `0–15d`, `16–30d`, `31–60d`, `60+d` from `order_date`, total billed vs collected vs pending, with direct `/orders/{id}?tab=payments` links.
  4. **Production & Dispatch Bottlenecks:** Orders by status, pending artwork proofs, overdue `target_dispatch_date` orders, and active production stage counts.
  5. **Product & Category Demand:** Top-quoted and top-ordered products and categories by quantity and taxable revenue.
- **Excel-Ready CSV Export (`GET /reports/export`):** UTF-8 BOM CSV export for each of the 5 report tabs.

### Pillar 2 — Global Search (`⌘K`) & Live Notification Bell (`AppHeader.vue`)
- **Global Search (`GET /search?q=...`):** `App\Http\Controllers\GlobalSearchController` searches `leads`, `customers`, `quotations`, and `orders` within `Auth::user()->company_id` (limit 5 per group).
- **Keyboard & UI (`AppHeader.vue`):** `⌘K` / `Ctrl+K` focuses search, debounced dropdown displays clickable categorized results, `Esc` closes.
- **Live Notification Bell (`HandleInertiaRequests` + `AppHeader.vue`):** Real counts for Overdue Follow-ups, Pending Discount Approvals, and Overdue Dispatches; pulsing red dot shown **only** when `total > 0`; popover links directly to `/followups`, `/quotations`, `/orders/dispatch-queue`.

### Pillar 3 — Security & Audit Log Governance (`/admin/audit-logs`)
- **Controller:** `App\Http\Controllers\AuditLogController` (`index`, `export`), restricted to `['super_admin', 'admin']`.
- **Unified Audit Feed:** Displays `LeadActivity` + `activity_log` (Spatie) scoped by `company_id`, filterable by user, event type, and date range, with CSV export.

### Pillar 4 — Go-Live Readiness & Automated Backups
- **Artisan Commands:**
  - `php artisan system:go-live-check`: Checks `APP_ENV`, `APP_DEBUG`, `APP_KEY`, storage permissions, pending migrations, and confirms dev-login routes are disabled in production.
  - `php artisan app:backup-db`: Creates timestamped database backup in `storage/app/backups/` with automatic pruning (`--keep-days=14`).
- **Admin System Health View:** Embedded in `/settings/company` (or `/admin/system-health`) showing live migration status, backup status, and environment readiness.

### Pillar 5 — Performance Indexes & Regression Quality Gate
- **Database Migration:** Add composite reporting indexes on `orders(company_id, order_date, status)` and `order_payments(company_id, payment_date)` if not already present.
- **Automated Tests (`tests/Feature/Phase6ReportsAndGoLiveTest.php`):** Full coverage of all 5 report tabs, CSV export, RBAC `403` enforcement, Global Search tenant isolation, Notification counts, and Artisan Go-Live commands.

---

## 3. Verification Standard (Zero-Defect Gate)
1. `php artisan migrate:status` — 0 pending migrations on MySQL `unique_crm`.
2. `php artisan test` — 100% pass rate (0 failures).
3. `php artisan system:verify` & `php artisan system:go-live-check` — all checks pass.
4. `npm run build` — 0 Vite/Vue errors.
5. Live Google Chrome E2E across `/reports` (all 5 tabs), `/admin/audit-logs`, `⌘K` Search, Notification Bell, and CSV Export — **0 console/page/HTTP errors, 0 layout overflow**.
