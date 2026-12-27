# Task Board

# Prioritized Task Backlog

## Email Center (local implementation)

- [ ] Review and implement the approved template scope in stages: [plan](EMAIL_CENTER_PLAN.md) and [micro tasks](EMAIL_CENTER_TASKS.md).
- [x] Apply the approved additive [storage proposal](EMAIL_CENTER_STORAGE_PROPOSAL.md) to local MySQL after isolated testing.
- [x] Connect version publishing and the manual quotation dispatch path; document limits and verify on isolated databases.
- [x] Connect local event dispatch, marketing email consent, retry controls and record history links. See [operations](../docs/EMAIL_CENTER_OPERATIONS.md).
- [x] Verify quotation and catalog PDF MIME through a loopback SMTP sink (EC-602).
- [x] Fix website consent preflight retry and verify concurrent event dispatch on isolated MySQL.
- [x] Verify connected event stop conditions and Chrome flows; fix Quick Enquiry quantity mapping (EC-315, EC-604, EC-607).
- [ ] Review remaining business variants, approved document/link sources and release gates. Production deployment and live sends require separate approval.

## P1 quotation sharing and webhook — 2026-12-16

- [x] Require internal clearance for public acceptance and sharing.
- [x] Verify webhook signatures and company scope; exempt only the webhook from CSRF.
- [x] Add quotation list email and WhatsApp actions with permission checks and PDF template support.
- [x] Generate and upload quotation PDFs for WhatsApp document messages without a public PDF URL.
- [x] Apply quotation email templates on modal opening and render quotation PDF emails with a branded HTML layout.
- [x] Run local regression tests and build the CRM assets.
- [ ] Verify the approved document template and signed delivery callbacks with Meta in an authorized environment before release.

## Rules

- Every task has an ID, owner/agent, priority, acceptance criteria and status.
- Keep tasks small enough to implement and verify independently.
- Do not mark complete without evidence.
- **Status:** Backlog ready for Phase 0 stabilization & implementation kickoff
- **Standard:** Atomic, test-driven tasks with explicit acceptance criteria

## Mandatory 5-Step Verification & Testing Protocol
Every single change, enhancement, or phase MUST pass all 5 steps before marking complete:
1. **Real MySQL Database Migration:** Run `php artisan migrate:status` and `php artisan migrate --force` on the live MySQL database (`unique_crm`). Zero pending migrations allowed.
2. **Automated Feature & Unit Tests:** Run `php artisan test` (must achieve 100% pass rate, 0 failures).
3. **End-to-End System & Live Route Audit:** Run `php artisan system:verify` (verifies live MySQL connection, table/column presence, eager-loaded Eloquent queries, and probes authenticated HTTP GET requests on all core screens).
4. **Frontend Production Build:** Run `npm run build` (must compile cleanly with 0 syntax or Vite errors).
5. **Language Compliance Audit:** Automatic verification confirming zero Marathi/Devanagari characters in codebase (`app/`, `resources/`, `routes/`).

## Backlog

### [TASK-001] Task title

- Status: `Backlog`
- Priority: `High / Medium / Low`
- Scope:
- Acceptance criteria:
    - [ ]
- Dependencies:
- Risks:
- Verification:

---

## In progress

### Hostinger deployment — `uniqueworld.co.in`

- Status: `Live on uniqueworld.co.in; DNS, HTTPS login, and targeted HTTP security checks verified; post-cutover follow-ups remain`
- Scope: Dedicated CRM release in the `uniqueworld.co.in` Hostinger site slot only; preserve every other website and shared hosting setting.
- Acceptance criteria:
  - [x] Remove unsafe shared-database, blind `public_html` move, and sample-seed instructions from the Hostinger deployment guide.
  - [x] Stage the reviewed release and Composer production dependencies in the domain-only release folder; preserve the current public root.
  - [x] Create a restrictive production `.env` template with blank app key and placeholder DB settings.
  - [x] Document a dedicated database, secret handling, non-public app files, preview checks, and rollback.
  - [x] Confirm target document root, web PHP 8.3, required extensions, and version-specific PHP 8.3 / Composer 2 CLI commands in hPanel.
  - [x] Owner confirmed the CRM-only database and backup before migration.
  - [x] Review the 21 production migrations; run `migrate --force` and `ProductionBootstrapSeeder --force` after approval.
  - [x] Pass CLI go-live readiness check (APP_KEY, writable folders, DB connectivity, 22 migrations, production debug policy).
  - [x] Owner reports the first Super Admin was created; no credentials recorded.
  - [x] Pass `system:verify` after adding the sessions migration and supporting production releases without frontend source.
  - [x] Update only the root `@` A record to Hostinger and verify DNS resolves to `82.112.239.74`.
  - [x] Verify HTTP-to-HTTPS redirect, HTTPS login response, security headers/cookie flags, and targeted private-path denial.
  - [ ] Implement authenticated downloads for CRM documents currently linked under `/storage/...`; direct storage remains blocked.
- Risks: Shared plan has other active websites; DNS and filesystem changes must remain scoped to the `uniqueworld.co.in` site.
- Verification: `php artisan test --compact` passed (129 tests, 1,038 assertions); `npm run build` passed using the preinstalled Vite 8.3.0 binary; `composer audit --no-dev --locked`, `composer check-platform-reqs --no-dev`, and `npm audit` passed. Lockfile selects patched Vite 8.3.3, but local package archive installation was blocked, so the build has not yet been rerun with that binary. See `docs/HOSTINGER_DEPLOYMENT.md`.

## Completed Modules

- **[MODULE-4] Phase 0–2 System Enhancements & Multi-Product Lead Integration** ✅
  - **Lead → Customer Conversion Mapping:** Mapped `lead.gst_number` → `customers.gstin`, `lead.address` → `billing_address`/`shipping_address`, `lead.pincode` → `customers.pincode`, and `lead.designation` → `customer_contacts.designation` in `LeadService::convertToCustomer`.
  - **Lead 1-Click Edit Modal:** Added comprehensive modal in `Leads/Show.vue` with `PUT /leads/{lead}` route, syncing `lead_items`, auto-updating summary and MOQ, with complete activity logging.
  - **Quotation Commercials Persistence:** Added `bank_account_id`, `payment_mode_id`, `dispatch_method_id` to `quotations`, and `print_position_id`, `print_position_name` to `quotation_items`. Loaded on Quotation Show and styled on DomPDF.
  - **Product Table UOM & Fabric Persistence:** Added `uom` (string 16) and `fabric_id` (foreign key) to `products` table, with UI controls and index badges.
  - **Subcategories Hierarchy & Grouping:** Seeded standard corporate gifting parent & child categories; grouped via `<optgroup>` across Product Create, Product Index Filter, and Lead Inquiries.
  - **Multi-Product Inquiries (`lead_items`):** Created `lead_items` table, dynamic repeater in Add/Edit modals, 360° breakdown card, and auto-population into Quotation Studio line items.
  - **Testing & Verification:** 6 new automated tests in `ComprehensiveSystemEnhancementsTest.php`; 52/52 tests passing (355 assertions). Frontend compiled cleanly in 733ms. 0 Devanagari characters in codebase.

- **[MODULE-3] Unified Masters Hub & 8-Pillar Foundation** ✅
  - Architectural Plan: [planning/MODULE3_UNIFIED_MASTERS_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/MODULE3_UNIFIED_MASTERS_PLAN.md)
  - 15 relational master tables created with foreign-key multi-tenancy (`company_id`).
  - 8 Business Pillars implemented: Pipeline, Apparel & Products, Branding, Production & Job-Work, Inventory & Packaging, Finance & Banking, Logistics & Dispatch, Templates & Legal.
  - 15 Eloquent Models with type casting and active scopes.
  - Robust `MasterDataController` with `Rule::unique` tenant-scoped validation, auto HSN/GST rate splitting, and referential integrity protection.
  - Interactive Unified Masters Hub UI (`Masters/Index.vue`) with tabbed 8-pillar navigation, sub-pills, search filters, and context-aware modals.
  - Sidebar updated with "Unified Masters" under Admin & Setup with "8 Pillars" badge.
  - 12 new feature tests added (`UnifiedMastersTest.php`); full test suite passes with 100% success rate (38 tests, 228 assertions).
  - 0 Devanagari characters in codebase; production build compiled in 631ms with 0 errors.

- **[MODULE-1] Brand Identity & Dynamic Multi-Color Theme Engine** ✅
  - Embedded Unique World logo, 4-color stripe (`#0284C7`, `#DC2626`, `#16A34A`, `#F59E0B`), favicon, and Admin Theme Picker with live instant reflection.
  - Zero Devanagari in software code/UI.
- **[MODULE-2] Human-Touch Lead Management & Seamless Quotation Bridge** ✅
  - 10 B2B business fields added to `leads` table and validated via `StoreLeadRequest`.
  - 3-section Enterprise Add Lead Modal with smart defaults and WhatsApp auto-copy.
  - Interactive 360° Lead Profile with 1-click WhatsApp, clipboard copy tooltips, and linked quotations.
  - Seamless Lead-to-Quotation pre-fill bridge (`/quotations/create?lead_id=...`).
  - 26 passing automated tests (164 assertions). Full build passed.

### [TASK-001] Atomic Sequence Generator & FY Calculation Engine

- **Priority:** High
- **Files to create/modify:**
    - Create: `database/migrations/xxxx_create_sequence_counters_table.php`
    - Create: `app/Services/SequenceService.php`
    - Modify: `app/Services/LeadService.php`, `app/Services/QuotationService.php`
    - Test: `tests/Unit/SequenceServiceTest.php`
- **Acceptance Criteria:**
    - [ ] `sequence_counters` table tracks prefix, FY, and atomic sequence with row lock.
    - [ ] Indian Financial Year correctly calculated (April 1 to March 31).
    - [ ] Concurrent tests verify no duplicate numbering under stress.

### [TASK-002] Fix Route Model Binding & Lead Detail View

- **Priority:** High
- **Files to modify:**
    - Modify: `routes/web.php` (`/leads/{lead}`)
    - Modify: `app/Http/Controllers/LeadController.php`
    - Test: `tests/Feature/LeadDetailTest.php`
- **Acceptance Criteria:**
    - [ ] Visiting `/leads/{lead}` successfully loads the lead model with relationships (owner, source, status, followups, activities).
    - [ ] Non-existent lead returns 404.

### [TASK-003] PHPUnit 12 Test Suite Remediation & Formatter

- **Priority:** Medium
- **Files to modify:**
    - Modify: `tests/Feature/Phase0Test.php` (prefix methods with `test_`)
    - Run: `vendor/bin/pint --dirty --format agent`
- **Acceptance Criteria:**
    - [ ] All test methods in `Phase0Test.php` execute under PHPUnit 12.
    - [ ] `php artisan test` reports 100% pass rate.
    - [ ] Pint formatting clean.

### [TASK-004] Dual Quotation Approval Engine Split

- **Priority:** High
- **Files to modify:**
    - Modify: `database/migrations/xxxx_create_product_and_quotation_tables.php` (or consolidation)
    - Modify: `app/Models/Quotation.php`
    - Modify: `app/Services/QuotationService.php`
    - Test: `tests/Feature/QuotationApprovalTest.php`
- **Acceptance Criteria:**
    - [ ] `internal_approval_status` (`not_required`, `pending`, `approved`, `rejected`) tracks discount sign-off.
    - [ ] `customer_acceptance` (`draft`, `sent`, `viewed`, `accepted`, `rejected`, `expired`) tracks client sign-off.
    - [ ] Order conversion blocked unless both internal approval and customer acceptance are complete.

---

## Phase 1 & 2: Sales & Quotation Completion

### [TASK-005] Lead Merge Quotation Reassignment & Soft Delete

- **Priority:** High
- **Acceptance Criteria:**
    - [ ] Lead merge reassigns follow-ups, notes, activities, and quotations to primary lead.
    - [ ] Secondary lead is soft deleted with status `merged`.

### [TASK-006] Quotation DomPDF Generation & Shareable Link

- **Priority:** High
- **Acceptance Criteria:**
    - [ ] Customer-facing PDF matches corporate brand template with GST breakdown.
    - [ ] Unique public acceptance token renders client view with Accept / Reject buttons.

---

## Phase 3: Order Management & Production Workflow (Active Track)

> **Detailed Micro-Task Plan:** See [planning/PHASE3_TASKS.md](file:///Users/sujeetsalunke/Sites/unique/planning/PHASE3_TASKS.md)

### [TASK-007] Order Schema & State Machine
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] `orders` and `order_items` tables created with full financial, PO, and delivery fields.
    - [ ] Orders created from approved quotations with PO reference and atomic `ORD/26-27/0001` sequence.
    - [ ] Stage templates (Stock Item vs Custom Order) supported.

### [TASK-008] Mandatory Customer Artwork Approval Gate (Hard Gate)
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] Designer uploads artwork proof mockups with placement notes.
    - [ ] Customer confirmation evidence recorded before order can transition to "In Production".
    - [ ] Hard gate blocks production transition for custom merchandise until client sign-off is verified.

### [TASK-009] Dispatch Queue & Delivery Challan Engine
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] Ready for Dispatch queue generates packing check and dispatch challans (`DC/26-27/0001`).
    - [ ] Courier tracking integration (`masters_dispatch_methods`) with consignment number.

### [TASK-010] Payment Schedule & Receipts Ledger
- **Priority:** High
- **Status:** Ready for Execution
- **Acceptance Criteria:**
    - [ ] Payment schedule (Advance % / Balance %) and payment receipts recorded with UTR number.
    - [ ] Live outstanding balance and payment status calculation.
    - [ ] Pre-dispatch payment safety check.
