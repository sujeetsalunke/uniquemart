# Phase 6: Enterprise Analytics (16 Reports), Global Intelligence & Go-Live — Task Checklist

## Batch 1 — Database Reporting Indexes
- [x] **TASK-P6-01**: Create `database/migrations/2026_12_04_000004_add_phase6_reporting_indexes.php` adding composite reporting indexes on `orders`, `order_payments`, `quotations`, and `leads`, and run `php artisan migrate --force` on MySQL `unique_crm`.

## Batch 2 — 16-Report Enterprise Engine (`ReportService` & `ReportController`)
- [x] **TASK-P6-02**: Create `app/Services/ReportService.php` implementing all **6 Business Suites (16 Reports)** strictly scoped by `company_id`, `from`..`to`, and optional `owner_id`:
  - [x] Suite A: `executive_overview`, `pipeline_funnel`, `growth_comparison`
  - [x] Suite B: `lead_source_roi`, `team_scorecard`, `lost_lead_analysis`
  - [x] Suite C: `quotation_performance`, `discount_governance`
  - [x] Suite D: `receivables_aging`, `gst_summary`, `payment_register`
  - [x] Suite E: `production_bottlenecks`, `vendor_jobwork`, `dispatch_tracker`
  - [x] Suite F: `product_demand`, `customer_clv`
- [x] **TASK-P6-03**: Create `app/Http/Controllers/ReportController.php` (`index`, `export`) with `$this->ensureRoles(['super_admin', 'admin', 'sales_manager', 'accountant'])` and UTF-8 BOM CSV streaming for all 16 reports; register `/reports` and `/reports/export` in `routes/web.php`.

## Batch 3 — Reports Hub UI (`Reports/Index.vue`) & Sidebar
- [x] **TASK-P6-04**: Create `resources/js/Pages/Reports/Index.vue` with 6 Suite Tabs, 16 Report Pills, Date Presets (`This Month`, `Last 30 Days`, `This FY`, `Custom`), Owner Filter, KPI Cards, SVG Visuals, Drill-down Links, and 1-click **Export CSV**.
- [x] **TASK-P6-05**: Add **Reports & Analytics** (`/reports`) and **Audit Logs** (`/admin/audit-logs`) to `resources/js/Components/AppSidebar.vue` with role-aware visibility.

## Batch 4 — Global Search (`⌘K`) & Live Notification Bell
- [x] **TASK-P6-06**: Create `app/Http/Controllers/GlobalSearchController.php` (`GET /search?q=...`) searching `leads`, `customers`, `quotations`, and `orders` scoped to `company_id`.
- [x] **TASK-P6-07**: Share real `notifications` counts (`overdue_followups`, `pending_discount_approvals`, `overdue_dispatches`, `total`) in `app/Http/Middleware/HandleInertiaRequests.php`.
- [x] **TASK-P6-08**: Upgrade `resources/js/Components/AppHeader.vue` with `⌘K` / `Ctrl+K` debounced Global Search dropdown and interactive Notification Bell popover.

## Batch 5 — Audit Governance & Go-Live Operations
- [x] **TASK-P6-09**: Create `app/Http/Controllers/AuditLogController.php` (`index`, `export`, admin-only) and `resources/js/Pages/Admin/AuditLogs.vue`.
- [x] **TASK-P6-10**: Create `app/Console/Commands/GoLiveCheckCommand.php` (`system:go-live-check`) and `app/Console/Commands/BackupDatabaseCommand.php` (`app:backup-db --keep-days=14`).
- [x] **TASK-P6-11**: Integrate Go-Live Readiness & Backup CLI tooling (`system:go-live-check` & `app:backup-db`).

## Batch 6 — Regression Tests & Full Verification
- [x] **TASK-P6-12**: Write `tests/Feature/Phase6ReportsAndGoLiveTest.php` testing all 16 reports, CSV exports, RBAC `403`, Global Search tenant isolation, Notification counts, Audit Logs, and Artisan Go-Live/Backup commands.
- [x] **TASK-P6-13**: Run `php artisan migrate:status`, `php artisan test`, `php artisan system:verify`, `php artisan system:go-live-check`, `npm run build`, and Live Chrome E2E across `/reports`, `/admin/audit-logs`, `⌘K` Search, and Notification Bell.
