# ERP System Audit — Retest

Audit date: 2026-12-05 (Asia/Kolkata)

## Goal and evidence

This retest checks the recent role-permission update throughout the app, repeats previously reported lead/quotation problems, runs the automated suite/build/live integrity command, and exercises selected end-to-end forms in Chrome. It does not claim every form or role has been fully tested.

Evidence: Chrome against `http://127.0.0.1:8000`; MySQL database `unique_crm` as provided by the user; repository routes/controllers/services/Vue pages/migrations/tests; PHPUnit; Vite build; `php artisan system:verify`. No credentials or personal contact data are recorded here.

## Results

- RBAC catalog: 21 modules × 5 actions = 105 permissions per role. The page shows 12 roles; seeded counts include super_admin 105/105, admin 102/105, telecaller 18/105.
- Telecaller access: allowed `/leads`, `/customers`, `/quotations`, `/orders`; denied `/team/roles`, `/team/users`, `/settings/company`, `/marketing/campaigns`, `/reports`, product create/PDF, lead import template, and `/orders/create`. Direct URL checks returned the expected 200/403 statuses.
- Lead ownership: Telecaller list included their own audit leads only (IDs 6 and 7); shared dashboard visibility is enabled in company settings, so dashboard totals include shared company leads. This difference needs policy confirmation; it is not asserted as an authorization leak.
- Role Matrix: Admin role selected; `leads.view` changed Company→Own, saved with success message, restored Own→Company, saved, reloaded, and confirmed Company remained. Role search for “Viewer” filtered the cards. No reset-to-default action was used.
- Re-tested BUG-AUD-003: create lead with optional budget blank now succeeds; saved as `LD/26-27/0007`.
- Re-tested BUG-AUD-004: customer link opens quote form with Existing Customer and that customer preselected; quote save succeeds (`QT/26-27/0006`). A revision draft (v2) was also saved (`QT/26-27/0006`, revision 2).
- New synthetic records: Telecaller customer ID 4 (`CUST/26-27/0004`), quotation ID 10 plus revision ID 11; master Lead Source `[AUDIT-TEST] Source Updated 20261205`; category `[AUDIT-TEST] Category 20261205`; inactive branding option `[AUDIT-TEST] Branding 20261205`; campaign `[AUDIT-TEST] Draft Campaign 20261205` saved as Draft with 0 messages sent; manual-only sequence `[AUDIT-TEST] Drip Sequence 20261205` created then paused with 0 enrollments. Product ID 4 was edited and its original synthetic name restored. Existing business records were not edited.
- Earlier audit synthetic records remain: lead ID 6, customer ID 3, product ID 4 / `UW-PROD-914`, quote ID 9, order ID 3, and explicitly fake payment ledger entry `RCPT/26-27/0001`. The payment record is test-only; no money was paid.
- `php artisan test`: PASS — 125 tests, 1,022 assertions. Tests use SQLite `:memory:`; this is not a MySQL E2E result.
- `npm run build`: PASS — Vite 8.3.0, 2,396 modules.
- `php artisan system:verify`: PASS — live MySQL `unique_crm`, 0 pending migrations, 73 critical tables/columns verified, eager loading verified, 21 route probes returned 200, language check passed. Route probes are not role-by-role checks.

## Ratings (1–5)

5 means strong and directly verified; 3 means usable with gaps or partial evidence; 1 means weak or little verification. Ratings are provisional where the end-to-end flow is incomplete.

| Module | Functionality | Flow | DB/table | Security | UI/UX | Test evidence | Evidence/limit |
|---|---:|---:|---:|---:|---:|---:|---|
| Login/dashboard | 4 | 4 | 4 | 3 | 4 | 4 | Admin and Telecaller sign-in/dashboard; shared dashboard leads differ from owner-scoped list. |
| Leads/follow-ups | 4 | 4 | 4 | 4 | 4 | 4 | Blank optional budget create fixed and verified; ownership scope checked. Follow-up placeholder remains. |
| Customers | 4 | 4 | 4 | 4 | 3 | 4 | Create/list/detail verified for Telecaller; edit/merge/document upload incomplete. |
| Products/categories | 4 | 4 | 4 | 4 | 4 | 4 | Synthetic category created; product ID 4 edit saved and original name restored. No media upload. |
| Branding options | 4 | 4 | 4 | 4 | 3 | 4 | Synthetic rate card created then disabled; no delete. |
| Quotations | 4 | 4 | 4 | 4 | 4 | 4 | Customer preselection fixed; quote and v2 draft saved. Acceptance/PDF/export not completed. |
| Orders/production | 3 | 3 | 4 | 4 | 3 | 4 | Telecaller order list allowed, create denied. Full production transitions were tested in earlier run only. |
| Dispatch/payments | 2 | 2 | 4 | 4 | 3 | 4 | No external shipment/payment; address gate and template concerns remain. |
| Users/team | 3 | 3 | 3 | 4 | 3 | 4 | Admin route works; Telecaller denied; user CRUD not exercised this run. |
| Roles/permissions | 4 | 4 | 4 | 4 | 3 | 5 | Save/restore/reload confirmed; all roles’ actions/scopes not manually enumerated. |
| Masters/settings | 4 | 4 | 4 | 4 | 3 | 4 | Synthetic Lead Source create/edit verified. Other groups/settings not saved. |
| Campaigns/drip | 3 | 3 | 3 | 4 | 3 | 4 | Draft campaign saved (0 sent); manual sequence created, then paused; launch/scheduler untested. |
| Reports/audit logs | 3 | 3 | 4 | 4 | 3 | 4 | Telecaller reports denied; report reconciliation/export not retested. |

## Current bugs and risks

See [`BUGS.md`](BUGS.md) for verified bugs, fixed items, and policy questions. Lead detail again showed `{company_name}` literally in the WhatsApp link. Remaining confirmed observations include unresolved WhatsApp placeholders and dispatch without a validated destination address. Earlier Lead optional-budget and customer-to-quote preselection bugs pass their retests and are marked fixed, pending regression confirmation on MySQL outside this browser run.

## Database assessment

See [`DATABASE_TABLES.md`](DATABASE_TABLES.md). Schema review covers migrations, models, foreign keys/index intent, and the live integrity command. It is not a complete per-table live data dump, orphan scan, query plan, backup/restore, or tenant-isolation audit. Do not use previous baseline row counts as current counts: synthetic audit rows have since been added.

## Advantages

- Broad CRM → quotation → orders → production/dispatch → payments/reporting coverage in one ERP.
- Granular permissions now have a role catalog, UI editor, persistence path, and service-level enforcement in many modules.
- Core PHPUnit suite, frontend build, and live integrity checks pass.
- Synthetic lead/customer/quotation and master-data form saves were confirmed in the browser.

## Disadvantages / limitations

- This is a focused retest, not proof every field, form, endpoint, export, role, browser size, or business transition works.
- External messaging, campaign delivery, payment, legal acceptance, shipment, and production vendor integrations were not triggered.
- MySQL was not used by PHPUnit; automated tests run on in-memory SQLite.
- Some ERP workflows rely on business policy not established in the audit, including partial payment before dispatch and address/pickup requirements.
- Audit test records remain in `unique_crm`; no cleanup was done.

## Files

Detailed findings: [`BUGS.md`](BUGS.md), [`MISSING_FEATURES.md`](MISSING_FEATURES.md), [`DATABASE_TABLES.md`](DATABASE_TABLES.md), and [`TEST_SCOPE_AND_PLAN.md`](TEST_SCOPE_AND_PLAN.md). Application code, schema, dependencies, and existing records were not changed by this audit; only clearly labeled audit data and the temporary permission test described above were written to the dedicated test database. The permission was restored and verified after reload.
