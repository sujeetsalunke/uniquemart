# Project Progress & Status Tracker

- **Last Updated:** 8 December 2026
- **Current Phase:** CRM Hostinger deployment live; post-cutover verification
- **Overall Status:** `CRM login live on uniqueworld.co.in; apex DNS and HTTPS verified; direct storage links remain blocked pending secure download route`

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
