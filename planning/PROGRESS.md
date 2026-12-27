# Project Progress & Status Tracker

- **Last Updated:** 18 December 2026
- **Current Phase:** Email Center local implementation
- **Overall Status:** Email Center publishing, selected CRM events, consent and dispatch controls verified locally. Release and business decisions remain open.

## Email Center stop checks and browser review — 18 December 2026

**Goal:** Verify queued events stop when their source changes and check CRM and website enquiry flows in Chrome.

**Evidence:** Connected events were triggered twice and checked for disabled rules. Additional tests cover changed lead and quotation states, cancelled orders, production and artwork, dispatch, payment, reorder and marketing suppression. Quiet hours and daily limits were checked separately. Chrome checked all five Email Center tabs, keyboard activation, preview validation, Admin/Viewer access, quotation list actions and history links, CRM email and quotation WhatsApp dialogs, and product, basket, contact and bulk enquiries at desktop and 375px widths.

**Fix:** Quick Enquiry sent `qty` where the CRM requires `quantity`, causing HTTP 422. The form now sends the CRM payload, retains branding notes, uses the contact name when company is omitted, and validates whole quantities up to 1,000,000.

**Files inspected:** Event resolver and dispatch service, Email Center and CRM dialogs, website enquiry forms, API validation and project documentation.

**Files changed:** `tests/Feature/EmailCenterEventsTest.php`; website Quick Enquiry, payload helper, product configurator, quantity validator and unit tests; API, flow and planning documents.

**Tests:** `php vendor/bin/phpunit --no-coverage` passed on isolated SQLite and socket-only MySQL: 207 tests, 1,786 assertions each. Website `npm test`, `node node_modules/typescript/bin/tsc --noEmit --incremental false`, and `npm run build` passed. CRM `npm run build -- --no-emptyOutDir` and isolated Chrome smoke checks passed. Browser scripts used disposable data; website fonts used a local substitute.

**Risks:** No external email or WhatsApp delivery was tested. Production, staging and the main database were not changed. The Chrome checks cover the specified flows and selected keyboard/role boundaries, not a full accessibility audit.

**Next:** Review EC-310 audience counts and remaining business copy; arrange separate staging and release approvals.

## Email Center concurrency and recovery — 17 December 2026

**Goal:** Verify duplicate protection and interrupted sends, and allow website consent requests to retry after SMTP preflight failure.

**Evidence:** On socket-only MySQL, eight event and manual workers and twelve quotation workers each produced one dispatch and one log per scenario. A worker was killed at a simulated send boundary; restart left it in `sending` without another log. Connected event sources were also tested for duplicate triggers and disabled-rule suppression.

**Files inspected:** Email Center dispatch, event, consent and existing feature tests.

**Files changed:** `app/Services/EmailMarketingConsent.php`, two Email Center feature tests and the operations and task documents. SMTP preflight now precedes the website opt-in request limit; uncertain sends retain the limit.

**Tests:** `php vendor/bin/phpunit --no-coverage` passed on isolated SQLite and MySQL: 203 tests and 1,721 assertions each. Concurrent and interrupted-worker checks used synthetic records and array mail in an isolated harness.

**Risks:** An interrupted send still needs provider review before any further action. External delivery and production rollout remain unverified. No main database or production changes were made.

**Next:** Finish remaining terminal-state and browser checks; review business copy and staging release gates.

## Email Center SMTP MIME verification — 16 December 2026

**Goal:** Complete EC-602 with an isolated SMTP sink for manual PDF messages.

**Evidence:** The quotation and catalog messages contained a PDF attachment with the expected filename and PDF signature, HTML matching the log after SMTP newline normalization, and a plain text alternative. The sink listens only on loopback and uses synthetic records.

**Files inspected:** `EmailService`, message rendering, quotation PDF generation and existing SMTP and dispatch tests.

**Files changed:** `tests/Fixtures/smtp_capture.php`, `tests/Feature/EmailCenterSmtpMimeTest.php` and the Email Center task trackers.

**Tests:** `php vendor/bin/phpunit --no-coverage` passed on isolated SQLite and socket-only MySQL: 201 tests, 1,664 assertions on each.

**Risks:** The loopback sink does not verify an external provider or inbox. No main database, production configuration or real recipients were used.

**Next:** Add concurrent duplicate and worker interruption coverage (EC-205/210), then complete the remaining event matrix.

## Email Center events and consent — 16 December 2026

**Goal:** Connect supported email flows, enforce marketing consent and expose dispatch controls in Admin.

**Evidence:** Selected lead, quotation, order, artwork decision, production, dispatch, payment confirmation and follow-up events use scoped dispatch records. Admin supports dry runs, explicit activation, history and eligible retries. Website forms collect optional consent and require signed confirmation. Invoice and receipt PDFs and payment links remain disabled at the owner's request. Artwork review links and overdue reminders also remain disabled pending approved sources.

**Files inspected:** Email Center services, CRM event callers, website enquiry forms, permissions, routes, tests and planning documents.

**Files changed:** Email Center services and controllers, CRM event callers, Admin and CRM screens, website consent forms, tests and the Email Center operations and planning documents. See [operations](../docs/EMAIL_CENTER_OPERATIONS.md) and [micro tasks](EMAIL_CENTER_TASKS.md).

**Tests:** `php vendor/bin/phpunit --no-coverage` passed on isolated SQLite and socket-only MySQL: 199 tests and 1,638 assertions on each. CRM `npm run build -- --no-emptyOutDir`, website `npm run typecheck`, `npm run test` (12 tests) and `npm run build` passed. The website build reported that ESLint was unavailable. Headless Chrome verified draft, publish, quotation rendering, rule save, history and a 375px layout; separate smoke checks covered quotation queueing and website consent using disposable data and array mail.

**Risks:** Distinct copy for some audiences and milestones still needs review. Production stages and tracking hosts require approved configuration. Provider delivery, worker crash recovery and staging rollout remain unverified. No real messages, production deployment or main database writes were made in this step.

**Next:** Complete the remaining event and content checks, then verify scheduler, worker and SMTP delivery in staging with an approved recipient. Activate individual rules only after owner approval.

## Email Center publishing and quotation dispatch — 16 December 2026

**Goal:** Connect the approved local storage to Admin and a bounded manual quotation flow.

**Evidence:** Admin saves drafts, publishes and copies earlier versions. The quotation form renders the published version and queues the PDF email with a request ID. The worker checks company access, quotation validity and fingerprint, and transactional suppression. SMTP uncertainty requires review. Rules and preferences can be saved; automatic events and marketing enforcement are not connected.

**Files inspected:** Email Center migrations, controllers, mail and quotation services, permission and tenancy code, Vue screens and planning documents.

**Files changed:** Email Center models, template and dispatch services, queue job, controllers, routes, sanitizer, Admin and quotation email screens, focused tests and documentation. See [operations](../docs/EMAIL_CENTER_OPERATIONS.md).

**Tests:** `php vendor/bin/phpunit --no-coverage` passed on isolated SQLite (183 tests, 1,476 assertions). `php vendor/bin/phpunit tests/Feature/EmailCenterPublishingDispatchTest.php --no-coverage` passed on disposable MySQL (12 tests, 59 assertions). `npm run build -- --no-emptyOutDir` passed. Headless Chrome on a separate SQLite instance verified draft, publish, quotation rendering and form submission, accepted dispatch history, rule save and a 375px layout. Mail used the array transport.

**Risks:** Queue workers and SMTP must be verified in staging. The new path is limited to published quotation templates; legacy sends remain unchanged. Ambiguous and stuck sends require provider review. No real email, production deploy or further main MySQL writes were performed.

**Next:** Connect additional events and verified marketing consent in bounded steps. Review retry backoff and crash reconciliation before automatic sending.

## Email Center storage — 16 December 2026

**Goal:** Apply the approved additive schema to the local CRM database.

**Evidence:** The connected `unique_crm` server was verified as local and writable. Six migrations created five tables: `email_center_templates`, `email_center_versions`, `email_automation_rules`, `email_dispatches`, and `email_recipient_preferences`. All six migration records were present and all five tables were empty immediately afterward. Existing business records were not backfilled.

**Files inspected:** Existing company, user and legacy template schema; the storage proposal and migration list.

**Files changed:** Six `database/migrations/2026_12_16_*.php` files, `tests/Feature/EmailCenterStorageTest.php`, and the schema, decision and planning documents.

**Tests:** A separate MySQL server with networking disabled accepted all six migrations. A transaction-scoped check confirmed seven constraint rejections and safe defaults. The isolated SQLite suite `php vendor/bin/phpunit --no-coverage` passed 171 tests and 1,417 assertions, including the migration removal guard. The local application used `php artisan migrate --path=...` with only the six new paths after a successful `--pretend` check.

**Risks:** Migration removal is intentionally blocked. Published immutability, dispatch state transitions, retry behavior and user attribution scope still need application checks. No production changes or automatic email activation were made.

**Next:** Implement company scoped models and version publishing, then dispatch and consent enforcement.

## Email Center — local verification, 16 December 2026

**Goal:** Start the approved email plan with safe rendering, SMTP and Admin views.

**Evidence:** Shared HTML and text rendering, a 30-type preview registry, company-scoped Admin access, branding, history, SMTP checks and explicit test sends are implemented. Quotation email attaches a PDF and rejects public quotation links. TLS refusal was checked against a loopback SMTP server that advertised AUTH without STARTTLS.

**Files inspected:** Email and automation services, password broker notification, settings and master controllers, permissions, routes, sidebar, quotation email modal, migrations and existing tests.

**Files changed:** `app/Services/EmailService.php`, `EmailMessageRenderer.php`, `EmailTemplateRegistry.php`, `app/Notifications/CompanyResetPassword.php`, `app/Http/Controllers/EmailCenterController.php`, related mail callers and settings routes, `config/email_center.php`, email views, Admin and quotation Vue screens, tests, and the Email Center planning and security documents.

**Verification:** In a separate copy with SQLite in memory, an array mail transport and blocked proxy access, `php vendor/bin/phpunit --no-coverage` passed 168 tests and 1,399 assertions. `npm run build` passed in that copy. An isolated headless Chrome smoke run (`node email-ui-smoke.cjs` in the temporary copy) checked login, preview, branding save, all five tabs and a 375px viewport. The Chrome run used a disposable SQLite file and synthetic user. The local workspace build also passed with `npm run build -- --no-emptyOutDir`; all previous manifest assets remain available. `git diff --check` passed.

**Limits:** Preview edits are temporary. Version publishing, rule editing, dispatch retries, marketing consent and new event wiring remain open. The local checks do not verify live SMTP delivery, inbox receipt or production behavior. The repository task protocol mentions live MySQL migrations; those require separate approval under AGENTS.md and were not run.

**Next:** Review [the additive storage proposal](EMAIL_CENTER_STORAGE_PROPOSAL.md). Test any approved migrations only on disposable databases first.

## Current deployment review — 2026-12-08

- Hostinger target checked: `uniqueworld.co.in` document root contains only Hostinger's `default.php`; website PHP 8.3 and required extensions are enabled. Default CLI PHP is 8.0.30; PHP 8.3.37 and Composer 2.9.8 work with the version-specific binary.
- Local verification: `php artisan test --compact` passed (129 tests, 1,038 assertions); `npm run build` passed with installed Vite 8.3.0; `composer audit --no-dev --locked` and `npm audit` report zero advisories for the lockfiles.
- Lockfile now selects patched Vite 8.3.3 and supporting dependencies. npm package downloads were blocked, so the patched Vite binary was not installed and the build was not rerun with it.
- The release archive was uploaded and extracted only to `/home/<Hostinger account>/domains/uniqueworld.co.in/crm/releases/20261208`; Composer production dependencies were installed with PHP 8.3. The owner filled the production `.env` DB fields; values are not recorded in the repository. Mode remains `0600`, `APP_DEBUG=false`, and `APP_KEY` is set (verified without displaying its value). The owner confirmed the database is dedicated to this CRM and backed up. Before migration, read-only `php artisan db:show` connected and reported zero tables. `/opt/alt/php83/usr/bin/php artisan migrate --force` completed all 21 migrations; a subsequent `migrate:status` showed them as `Ran`. `db:seed --class=ProductionBootstrapSeeder --force` completed successfully.
- Migration `2026_12_08_000001_create_sessions_table` applied after `system:verify` exposed the missing table for the configured database session driver; the release now has 22 applied migrations.
- `/opt/alt/php83/usr/bin/php artisan system:go-live-check` passed for APP_KEY, writable runtime directories, active MySQL, all 22 migrations, and production debug policy. After adjusting `system:verify` for omitted development-only `resources/js`, `/opt/alt/php83/usr/bin/php artisan system:verify` completed with all integrity checks passed. These are CLI checks and do not establish HTTP exposure security or preview behavior.
- The owner reports the first administrator was created. The original `public_html/default.php` remains intact and has a domain-scoped backup. Only the `uniqueworld.co.in` Hostinger root was configured; no other website or shared setting was changed.
- DNS resolves to `82.112.239.74`; HTTP redirects to HTTPS and `/login` returns `200`. Targeted checks denied `.env` and `/storage` paths, and checked security headers/cookie flags. `/storage` direct links remain intentionally blocked until authenticated download routes exist. Detailed evidence and rollback paths are in `docs/HOSTINGER_DEPLOYMENT.md`.

---

## 0. Mandatory 5-Step Verification Protocol
1. **Real MySQL Migrations:** `php artisan migrate:status` + `php artisan migrate --force` on `unique_crm`.
2. **Automated Tests:** `php artisan test` (100% pass rate).
3. **Live System & Route Audit:** `php artisan system:verify` (Live DB schema, queries, and authenticated HTTP route probes).
4. **Frontend Asset Build:** `npm run build` (0 Vite/Vue errors).
5. **Language Compliance:** 0 Devanagari characters in codebase files.

---

## 1. Latest Update
- **Phase 0–2 Critical Enhancements & Master Synchronization Completed:**
  - **Lead → Customer Conversion Mapping:** Mapped `lead.gst_number` → `customers.gstin`, `lead.address` → `billing_address`/`shipping_address`, `lead.pincode` → `customers.pincode`, and `lead.designation` → `customer_contacts.designation` in `LeadService::convertToCustomer`.
  - **Lead 1-Click Edit Modal:** Added modal in `Leads/Show.vue` with `PUT /leads/{lead}` endpoint, updating company details, contact info, commercial budget, priority, and multi-product inquiry items.
  - **Quotation Commercials Persistence:** Persisted `bank_account_id`, `payment_mode_id`, `dispatch_method_id` on `quotations` table, and `print_position_id`/`print_position_name` on `quotation_items`. Rendered on Quotation Show and DomPDF.
  - **Product Table UOM & Fabric Persistence:** Added `uom` (default 'PCS') and `fabric_id` (foreign key) to `products` table, with UI controls and index badges.
  - **Subcategories Hierarchy & Grouping:** Seeded standard corporate gifting parent & child categories; rendered `<optgroup>` groupings in Product Create, Product Index Filter, and Lead Inquiry dropdowns.
  - **Multi-Product Inquiries (`lead_items`):** Created `lead_items` table, dynamic repeater in Add/Edit modals, 360° breakdown card, and auto-population into Quotation Studio line items.
  - **Full Test Suite & Build Verification:** 52/52 tests passing (355 assertions); `npm run build` completed in 733ms with 0 errors; 0 Devanagari characters in code/UI.

---

## 2. Milestone Summary

| Milestone | Target Scope | Status | Verification Evidence |
|---|---|---|---|
| **Milestone 0: Audit & Baseline** | Clean repository, verified tech stack, architectural contracts | **COMPLETE** | Full audit report & documentation suite |
| **Milestone 1: Foundation Hardening** | Phase 0: Atomic sequences, tenancy scopes, clean migrations | **COMPLETE** | SequenceServiceTest, Phase0Test green |
| **Milestone 2: Sales Pipeline** | Phase 1: Leads, <2h SLA clock, Follow-up scheduling, Customer conversion | **COMPLETE** | Phase1SalesPipelineTest green |
| **Milestone 3: Products & Quotes** | Phase 2: Catalog, Variants, Quotations, DomPDF, Client Acceptance Portal | **COMPLETE** | Phase2Test green (21 tests total) |
| **Milestone 4: Orders & Production**| Phase 3: Orders, Optional Artwork, Production Stages, Dispatch, Payments Ledger | **COMPLETE** | `Phase3OrderManagementTest` green (69/69 tests, 435 assertions) |
| **Milestone 5: Channels & Comm.** | Phase 4: Direct WhatsApp Cloud API, Email, Webhooks | Planned | Spec §9 |
| **Milestone 6: Automation** | Phase 5: Rule Engine, Bulk Campaigns | Planned | Spec §7.12–7.14 |
| **Milestone 7: Analytics & Go-Live**| Phase 6: Reports, Audit retention, Disaster recovery | Planned | Spec §10, 14, 15 |
