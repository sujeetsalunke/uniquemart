# Module 3: Unified Masters Hub & 8-Pillar Foundation — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Establish an enterprise-grade, race-condition-free, 100% dynamic Master Data Architecture across 8 core business pillars for Unique World (Customized Apparel, Corporate Gifting, Promotional Merchandise), eliminating all hardcoded options, scattered navigation, and vendor/production blindspots.

**Architecture:** 
- Multi-tenant relational schema with `company_id` scoped to `companies.id` on every table.
- Eloquent Models with explicit `$fillable`, strict type casting, and relationship definitions.
- Centralized `MasterDataController` backed by dedicated FormRequest validation.
- Responsive, tabbed Single-Page Vue 3 Inertia interface (`Masters/Index.vue`) categorized into 8 logical business pillars.
- Zero Marathi text in code, database, error messages, and UI templates (strict English-only application rule).

**Tech Stack:** Laravel 11, MySQL 8, Vue 3, Inertia.js, Tailwind CSS v4, Lucide Vue Next, PHPUnit 11.

**Spec Reference:** `Final UNIQUE WORLD CRM Vertion - 1.docx §3, §6, §7, §8, §14` and `UNIQUE WORLD STORE.docx`.

---

## Global Constraints

- **Language Rule:** Strictly 100% clean English across all table names, column names, validation messages, form labels, placeholders, and UI text. (Marathi is ONLY for conversational responses to the user).
- **Multi-Tenancy:** Every master table MUST include `company_id` foreign key with `cascadeOnDelete()`. All queries must filter by `Auth::user()->company_id`.
- **Referential Integrity:** Deletions of master items referenced by active leads, quotes, products, or orders must be prevented with a clear user-friendly error message. Soft-deletes or `is_active` toggles preferred.
- **Color Consistency:** Theme variables from `resources/css/app.css` and brand accents (`#0284C7` Royal Blue, `#DC2626` Crimson Red, `#16A34A` Emerald Green, `#F59E0B` Amber Gold).

---

## Review Focus (Edge Cases & Safety Rules)

1. **Company Isolation:** Users from Company A must never view, update, or delete master data belonging to Company B.
2. **Duplicate Uniqueness:** Name/code uniqueness constraints must be scoped per company (e.g. `unique(['company_id', 'code'])`), not globally across the entire table.
3. **Foreign Key Protection:** Deleting a Master (e.g. a Tax Slab or Size) must not cascade-delete products or quotes using that master; it must restrict or prompt to deactivate.
4. **Data Type Precision:** Rates (`gst_rate`, `cgst_rate`, `cost_per_unit`, `chest_size_inches`) must use `decimal` with exact scale, never floating-point `float`/`double`.
5. **No Broken Links:** Existing `/masters` routes and relationships must continue functioning seamlessly without breaking previous test suites.

---

## Task Breakdown

### [TASK-301] Master Database Migrations for 8 Pillars
**Files:**
- Create: `database/migrations/2026_11_27_170000_create_unified_masters_tables.php`
- Modify: `database/migrations/2026_09_01_000001_create_foundation_tables.php` (verify compatibility)

**Step-by-step checklist:**
- [x] Create migration file `2026_11_27_170000_create_unified_masters_tables.php`.
- [x] Define `masters_industries` (id, company_id, name, slug, icon, sort_order, is_active, timestamps).
- [x] Define `masters_fabrics` (id, company_id, name, gsm, composition, suitable_for, is_active, timestamps).
- [x] Define `masters_sizes` (id, company_id, category_type, code, name, chest_size_inches, sort_order, is_active, timestamps).
- [x] Define `masters_colors` (id, company_id, name, hex_code, is_active, timestamps).
- [x] Define `masters_uoms` (id, company_id, code, name, is_fractional, is_active, timestamps).
- [x] Define `masters_print_positions` (id, company_id, applicable_category, name, code, max_print_width_cm, max_print_height_cm, sort_order, is_active, timestamps).
- [x] Define `masters_production_stages` (id, company_id, stage_code, name, sort_order, color_tag, is_mandatory, is_active, timestamps).
- [x] Define `masters_sample_statuses` (id, company_id, name, sort_order, color_tag, is_active, timestamps).
- [x] Define `masters_vendors` (id, company_id, vendor_code, name, service_type, contact_person, phone, email, gstin, city, address, payment_terms_days, is_active, timestamps).
- [x] Define `masters_warehouses` (id, company_id, name, code, address, city, is_default, is_active, timestamps).
- [x] Define `masters_packaging_types` (id, company_id, name, cost_per_unit, is_active, timestamps).
- [x] Define `masters_tax_slabs` (id, company_id, hsn_code, description, gst_rate, cgst_rate, sgst_rate, igst_rate, is_active, timestamps).
- [x] Define `masters_bank_accounts` (id, company_id, account_title, bank_name, account_holder_name, account_number, ifsc_code, branch_name, upi_id, qr_code_image_path, is_primary, is_active, timestamps).
- [x] Define `masters_whatsapp_templates` (id, company_id, code, title, template_body, available_variables, is_active, timestamps).
- [x] Define `masters_terms_presets` (id, company_id, title, terms_content, is_default, is_active, timestamps).
- [x] Add `tracking_url_template` and `contact_phone` to `masters_dispatch_methods`.
- [x] Execute `php artisan migrate --force` and verify schema structure.

---

### [TASK-302] Master Data Seeder for B2B Industry Defaults
**Files:**
- Create: `database/seeders/UnifiedMasterDataSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`

**Step-by-step checklist:**
- [x] Create `UnifiedMasterDataSeeder.php`.
- [x] Seed 9 realistic B2B Industries (School, Hospital, Factory, Hotel, Corporate, etc.).
- [x] Seed 6 core apparel fabrics (100% Cotton 180/220 GSM, Honeycomb Matty 240 GSM, Dry-Fit, Poly-Cotton, Oxford).
- [x] Seed 12 standard adult and kids sizes with chest measurement charts.
- [x] Seed 10 corporate color swatches with exact HEX codes.
- [x] Seed standard Units of Measurement (PCS, SET, BOX, PAIR).
- [x] Seed 9 logo / print positions (Left Chest, Back Center, Sleeve, Cap Front, etc.).
- [x] Seed 9 manufacturing production stages (Artwork, Sourcing, Cutting, Printing, Embroidery, Stitching, QC, Packing, Dispatch).
- [x] Seed 7 physical sample lifecycle stages.
- [x] Seed sample warehouse locations (Main Bhosari Warehouse, Sample Display Room).
- [x] Seed standard B2B packaging options (Clear Polybag, Master Carton 50 pcs).
- [x] Seed key Indian HSN & GST slabs (6105 @ 18%, 6109 @ 5%/18%, 4202 @ 18%, 4820 @ 12%, 6505 @ 12%, 9617 @ 18%).
- [x] Seed default company bank account details and UPI format.
- [x] Seed 5 production-ready B2B WhatsApp templates with dynamic `{contact_name}`, `{quote_code}`, `{quote_link}` variables.
- [x] Seed 3 quotation legal terms presets (Apparel, Ready Stock, Institutional).
- [x] Execute seeder and verify row counts in database.

---

### [TASK-303] Eloquent Models with Scopes & Type Casts
**Files:**
- Create: `app/Models/Industry.php`
- Create: `app/Models/Fabric.php`
- Create: `app/Models/Size.php`
- Create: `app/Models/Color.php`
- Create: `app/Models/Uom.php`
- Create: `app/Models/PrintPosition.php`
- Create: `app/Models/ProductionStage.php`
- Create: `app/Models/SampleStatus.php`
- Create: `app/Models/Vendor.php`
- Create: `app/Models/Warehouse.php`
- Create: `app/Models/PackagingType.php`
- Create: `app/Models/TaxSlab.php`
- Create: `app/Models/BankAccount.php`
- Create: `app/Models/WhatsappTemplate.php`
- Create: `app/Models/TermsPreset.php`

**Step-by-step checklist:**
- [x] Create each model class with strict `$fillable` arrays.
- [x] Configure proper attribute casting (`boolean`, `decimal:2`, `json`, `integer`).
- [x] Add `scopeActive($query)` query scopes for clean controllers.
- [x] Define reciprocal relationships to `Company`.

---

### [TASK-304] MasterDataController & Validated CRUD Endpoints
**Files:**
- Modify: `app/Http/Controllers/MasterDataController.php`
- Modify: `routes/web.php`

**Step-by-step checklist:**
- [x] Create validation rules with `Rule::unique` scoped to company ID per master type.
- [x] Refactor `MasterDataController::index` to load and pass all 8 Pillars to the Inertia view.
- [x] Implement generic, secure `storeItem` and `updateItem` methods with company ID injection.
- [x] Implement dependency-safe `destroyItem` method that checks foreign key usage before deleting.
- [x] Register clean REST routes under `/masters/{type}` in `routes/web.php`.

---

### [TASK-305] Unified Masters Hub Frontend UI
**Files:**
- Modify: `resources/js/Pages/Masters/Index.vue`

**Step-by-step checklist:**
- [x] Redesign `Masters/Index.vue` header and tab navigation into 8 distinct Pillars with icon badges.
- [x] Add secondary sub-pill navigation inside multi-table pillars (e.g. Apparel: Fabrics, Sizes, Colors, UOM).
- [x] Build search & filter toolbar for each table.
- [x] Build dynamic Add/Edit modal that renders context-aware input fields (e.g. Color Picker for Colors, Dropdown for Categories, Textarea with variable tags for WhatsApp templates).
- [x] Ensure 100% simple, clean English across all labels, placeholders, tooltips, and empty states.

---

### [TASK-306] Navigation Architecture & Sidebar Cleanup
**Files:**
- Modify: `resources/js/Components/AppSidebar.vue`

**Step-by-step checklist:**
- [x] Move "Master Data" to a prominent **"Unified Masters"** entry with "8 Pillars" badge.
- [x] Consolidate scattered entries so Admin has one single source of truth for all configurations.
- [x] Ensure active state indicators (`$page.url.startsWith('/masters')`) highlight properly.

---

### [TASK-307] Real Automated Testing & Verification Gate
**Files:**
- Create: `tests/Feature/UnifiedMastersTest.php`

**Step-by-step checklist:**
- [x] Test multi-tenant isolation (Company A cannot view or mutate Company B's masters).
- [x] Test validation enforcement (e.g. duplicate code rejected, missing required fields).
- [x] Test deletion guard (deleting in-use master returns validation error).
- [x] Run `npm run build` and verify 0 frontend errors.
- [x] Run `php artisan test` and verify 100% pass rate (38 tests, 228 assertions).
- [x] Scan for zero Devanagari/Marathi characters in code/UI.
