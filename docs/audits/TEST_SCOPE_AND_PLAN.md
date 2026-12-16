# ERP Full Test: Scope, Run Log, and Remaining Work

Audit date: 2026-12-05 (Asia/Kolkata)

## Test prerequisites and boundaries

- Local app and Chrome at `http://127.0.0.1:8000` were available.
- User supplied Admin and Telecaller credentials; they are intentionally omitted from this report.
- User identified MySQL `unique_crm` as the test database and authorized full testing. Synthetic `[AUDIT-TEST]` records were added. Existing business records were not edited.
- External email/WhatsApp/payment/courier sandbox access was not established. No real message, payment, dispatch, legal acceptance, or marketing launch was submitted.
- A temporary Admin `leads.view` scope change Company→Own was saved and immediately restored Own→Company; after reload Company was still present.

## What a complete audit covers

1. Inventory routes, navigation, forms, buttons, status changes, schema/migrations, reports, integrations, and automated tests.
2. Login/session, role visibility, direct URL access, action authorization, and data scopes for each role.
3. Each form: required/optional validation, invalid/duplicate/boundary values, relationships, save, list/detail, edit, and allowed reversible operations.
4. End-to-end CRM/catalog/quotation/order/production/payment/dispatch/report flows using only synthetic data.
5. Database persistence, numbers/tax/relationships, FK/null/unique constraints, scope isolation, audit events, and live DB migration state.
6. Report filters and export reconciliation; communication token preview without sending; integration/scheduler status.
7. Functional, flow, schema, access, UI, and test coverage ratings with evidence, severity, and limitations.

## Actual browser run log

| Module / flow | Action and observed result | Coverage status |
|---|---|---|
| Admin and Telecaller login | Both sessions opened and role-specific nav/dashboard displayed. | Tested, not full auth abuse/reset coverage. |
| RBAC matrix | 12 roles visible; Admin `leads.view` changed to Own, saved successfully, restored to Company, saved, reload confirmed. Viewer role search filtered cards. | Save/persist/restore flow passed; not every role/action combination. |
| Telecaller protected routes | Selected CRM routes returned 200; users/roles/settings/marketing/reports, product create/PDF, import template and order-create returned 403. | Selected allow/deny paths passed. |
| Lead create/scope/update | Blank optional budget lead created; list showed own test leads. Shared company lead KPI was present on dashboard under configured visibility option. Edited own synthetic lead ID 7, saved, then restored its original name; timeline showed both updates. | Create, own-list scope, and update round-trip tested. |
| Customer create/handoff | Synthetic customer created and visible in directory/detail; customer_id handoff to quote form preselected Existing Customer. | Create and handoff tested; edit/merge/upload not tested. |
| Quote create/revision | Telecaller saved a quote with tax lines and a draft revision v2. No legal acceptance. | Create/revision draft tested; export/acceptance incomplete. |
| Master data | Created `[AUDIT-TEST] Source 20261205`, edited it to `[AUDIT-TEST] Source Updated 20261205`; both success alerts and table rows appeared. | One master group create/edit tested; no delete. |
| Product update | Edited synthetic product ID 4 name and saved; catalog success message appeared. Changed it back to its original synthetic name and saved again. | Update round-trip passed; photo replacement not tested. |
| Categories | Created `[AUDIT-TEST] Category 20261205` as a root category with default UOM/GST template fields. | Create passed; edit/delete not tested. |
| Branding options | Added `[AUDIT-TEST] Branding 20261205`, then edited it to Disabled. | Create/update passed; left inactive; no delete. |
| Campaigns | Saved `[AUDIT-TEST] Draft Campaign 20261205` with Draft mode selected; list shows DRAFT and Messages Sent 0. | Draft save passed; not launched. |
| Drip sequences | Saved `[AUDIT-TEST] Drip Sequence 20261205`, manual trigger with 2 prefilled steps; no enrollments. Paused it immediately. | Create/pause passed; no enrollment or send. |
| Earlier audit: product | Product id 4 / SKU `UW-PROD-914` created with category, variant, MOQ, tax/HSN, stock, tier pricing. | Create/list passed in earlier session; edit/upload not tested. |
| Earlier audit: order/production | Synthetic direct PO order created and moved through production-ready-for-dispatch statuses. | Selected transition flow passed; no shipment. |
| Earlier audit: payment ledger | Fake receipt `RCPT/26-27/0001` saved with test note; ledger math updated. | Synthetic ledger only; no actual payment. |
| Dispatch | Empty challan submission stopped on required courier/transport field. Addressless ready order in queue observed. | Validation partial; no dispatch submitted. |
| Campaign/drip | Forms, audience preview, and sequence steps inspected; no save/launch or message send. | Read-only inspection. |
| Reports | GST/HSN report opened in prior run; this retest did not reconcile/download reports. | Partial. |

## Automated and live checks

| Command | Outcome | Limitation |
|---|---|---|
| `php artisan test` | PASS — 125 tests, 1,022 assertions | PHPUnit uses in-memory SQLite, not live MySQL. |
| `npm run build` | PASS — Vite 8.3.0, 2,396 modules | Compile/build only; not browser runtime coverage. |
| `php artisan system:verify` | PASS — MySQL `unique_crm`; 0 pending migrations; 73 critical tables/columns; eager loading; 21 route probes returned 200; language check passed. | Route probes do not validate all roles or workflows. |

## Synthetic audit data currently retained

Earlier browser run: lead ID 6 / `LD/26-27/0006`, customer ID 3 / `CUST/26-27/0003`, product ID 4 / `UW-PROD-914` (original synthetic name restored after edit test), quotation ID 9 / `QT/26-27/0005`, order ID 3 / `ORD/26-27/0003`, fake receipt `RCPT/26-27/0001` (₹1,000 test ledger entry only).

Retest: Telecaller lead ID 7 / `LD/26-27/0007` (original company name restored after edit test; activity timeline has two test updates), customer ID 4 / `CUST/26-27/0004`, quotation ID 10 / `QT/26-27/0006`, draft revision ID 11, master source ID 21 named `[AUDIT-TEST] Source Updated 20261205`, `[AUDIT-TEST] Category 20261205`, inactive `[AUDIT-TEST] Branding 20261205`, draft campaign `[AUDIT-TEST] Draft Campaign 20261205` (0 sent), and paused manual sequence `[AUDIT-TEST] Drip Sequence 20261205` (0 enrolled).

Do not treat these as customer/business activity. They remain in the named test database; this audit did not delete or clean them up.

## Remaining for full completion

- Test every form’s create/edit/validation and reversible operations, including user/team, category edit, all master groups, settings, uploads, lead/customer merge, customer edit, and remaining product/catalog cases.
- Execute the full 12-role × 21-module × 5-action permission test matrix, with user-specific own/team/company/none data checks and audit-event verification.
- Retest lead line quantity consistency; test dispatch address/pickup policy after confirmation.
- Complete synthetic quote→order→production→dispatch→delivered lifecycle without external shipment or real payment.
- Reconcile all 16 reports and exports against source data.
- Verify MySQL constraints/orphans/tenant isolation and browser/mobile/accessibility behavior in an isolated setup.

## Safe execution rule

Use explicitly labeled synthetic records; do not change/delete seed business records. Do not submit real external communications, payments, customer acceptance, or shipment. Before cleanup, produce a scoped ID list and backup/restore plan; test records are currently left in place.
