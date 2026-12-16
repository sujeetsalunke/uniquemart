# ERP Audit: Bugs and Retest Outcomes

Audit date: 2026-12-05 (Asia/Kolkata). Findings are limited to observed behavior and inspected code. Severity is provisional until business policy is confirmed.

## Confirmed outstanding bugs

| ID | Severity | Module | Finding | Evidence | Suggested fix |
|---|---|---|---|---|---|
| BUG-AUD-001 | High | Dispatch | A ready order with no delivery address appears in dispatch queue; backend request/service paths do not enforce a destination or explicit pickup mode before dispatch creation. No challan was submitted. | Browser queue observation and `StoreOrderDispatchRequest` / `OrderService::createDispatch()` source review. | Require address or explicit pickup destination in UI, request validation, and service; add regression tests. |
| BUG-AUD-002 | Medium | WhatsApp follow-ups | Lead detail WhatsApp link again contains literal `{company_name}`. The dispatch template link was also observed with `{order_code}`, `{box_count}`, `{courier_name}`, and `{tracking_no}` unresolved. | Browser preview/link plus Vue/template source. No message was sent. | Centralize template rendering; validate required variables; disable send/link when tokens remain unresolved. |

## Previously reported bugs: retested

| ID | Previous finding | Retest result | Status |
|---|---|---|---|
| BUG-AUD-003 | Blank optional Estimated Budget caused Lead create to fail with MySQL NOT NULL error. | Telecaller created lead with budget left blank; save/list succeeded; displayed value was ₹0. Record `LD/26-27/0007`. | **Fixed in current workspace; browser retest passed.** |
| BUG-AUD-004 | Customer detail `customer_id` did not preselect the customer in quotation form. | Customer ID 4’s “Create Quotation” path opened Existing Customer mode with that customer selected; quote save succeeded. | **Fixed in current workspace; browser retest passed.** |
| BUG-AUD-005 | Lead header quantity and initial line quantity differed (50 vs 100). | Not re-tested in this run. | **Unresolved / needs retest.** |

## RBAC retest

The recent permission changes passed these checks:

- All 12 roles are visible; matrix identifies 21 modules × 5 actions (105 rules).
- Telecaller’s selected protected URLs returned 403; permitted CRM list/detail routes returned 200.
- Admin `leads.view` was changed Company→Own and saved, then restored Own→Company and saved. After reload, Company remained. The user explicitly authorized the temporary change and immediate restoration.
- Role search filtered to Viewer.

This does not prove every endpoint in every role is correct. `php artisan system:verify` reports all 21 authenticated route probes return 200 using its configured test identity; it is not a role matrix test. `php artisan test` passed 125 tests / 1,022 assertions, including the available feature tests.

## Policy questions / risks

- Dispatch/payment policy: audit did not establish whether partial payment is allowed before shipment, nor whether addressless pickup is a valid business case.
- Telecaller dashboard shows shared company lead totals when `telecaller_shared_leads_visibility=1`, while the Leads list is owner-scoped. This may be intentional KPI sharing; confirm expected policy.
- Role permission changes are checked for persistence, but audit log coverage and every role/module/action combination were not manually verified.

## Not tested / not claimed

No live email/WhatsApp, campaign launch, payment transaction, legal quotation acceptance, challan dispatch, existing seed record update/delete, or cleanup was performed. Synthetic audit data remains in the dedicated test database. See [`TEST_SCOPE_AND_PLAN.md`](TEST_SCOPE_AND_PLAN.md).
