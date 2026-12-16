# Module 5: Dynamic Category-Driven Product Management & Simplified Masters Hub — Micro-Task Board

> **Implementation Plan:** [planning/MODULE5_DYNAMIC_PRODUCT_AND_SIMPLIFIED_MASTERS_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/MODULE5_DYNAMIC_PRODUCT_AND_SIMPLIFIED_MASTERS_PLAN.md)  
> **Status:** COMPLETE (All Waves 1–3, Tasks 5.1–5.7 Done)

---

## Wave 1: Category Profiles, Non-Apparel Sizes & Full Product CRUD

### Task 5.1: Migration for Category Profiles & Non-Apparel Sizes
**Files:**
- Create: `database/migrations/2026_12_04_000002_add_dynamic_profile_to_product_categories_and_seed_capacities.php`
- Modify: `app/Models/ProductCategory.php`

- [x] **Step 1:** Add `default_uom`, `show_fabric_spec`, `variant_dimension_label`, `default_hsn_code`, `default_gst_rate`, `is_kit` to `product_categories`.
- [x] **Step 2:** Populate existing standard corporate gifting categories (`Apparel`, `Drinkware`, `Bags`, `Stationery`, `Gift Sets`) with accurate profiles.
- [x] **Step 3:** Alter `masters_sizes.category_type` from `enum` to `string(32)` (MySQL + SQLite compatible) and seed non-apparel dimensions/capacities (`350ml`, `500ml`, `750ml`, `1000ml`, `A5`, `A4`, `14 Inch`, `15.6 Inch`, `Standard`).
- [x] **Step 4:** Run `php artisan migrate --force` on real MySQL (`unique_crm`) and verify `php artisan migrate:status`.

---

### Task 5.2: Category Profile Management (`ProductCategoryController` & `Categories/Index.vue`)
**Files:**
- Modify: `app/Http/Controllers/ProductCategoryController.php`
- Modify: `resources/js/Pages/Products/Categories/Index.vue`
- Test: `tests/Feature/DynamicProductManagementTest.php`

- [x] **Step 1:** Update `ProductCategoryController::store` & `update` to validate `parent_id` scoped to `company_id` and persist `default_uom`, `show_fabric_spec`, `variant_dimension_label`, `default_hsn_code`, `default_gst_rate`, `is_kit`.
- [x] **Step 2:** Update `Categories/Index.vue` Add/Edit modal with clean, plain-English controls for Category Behavior Profile so any newly created category automatically drives `Add Product`.

---

### Task 5.3: Full Product CRUD, Photo Upload, Clone & Tenant-Scoped Validation
**Files:**
- Create: `app/Http/Requests/StoreProductRequest.php`, `app/Http/Requests/UpdateProductRequest.php`
- Modify: `app/Http/Controllers/ProductController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/DynamicProductManagementTest.php`

- [x] **Step 1:** Write failing tests for:
  - Creating a non-apparel product (e.g. Tech Gadget / Bottle) with zero variants and custom `uom`.
  - Duplicate `sku` within same `company_id` rejected cleanly with validation error.
  - Editing a product (`GET /products/{product}/edit`, `PUT /products/{product}`) updates price, variants, and photo.
  - Cloning a product (`POST /products/{product}/clone`) creates a clean copy with unique `-COPY` SKU.
  - Toggling status (`POST /products/{product}/toggle-status`) flips `is_active`.
- [x] **Step 2:** Implement `StoreProductRequest`, `UpdateProductRequest`, `ProductController` (`edit`, `update` with ID-preserving variant sync, `clone`, `toggleStatus`, `product_media` upload), filter `is_active = true` in `QuotationController::create()`, and register routes.
- [x] **Step 3:** Run `php artisan test --filter=DynamicProductManagementTest` and verify PASS.

---

## Wave 2: 100% Dynamic & Simple Product UI (`Create`, `Edit`, `Index`)

### Task 5.4: Dynamic Category-Driven `Products/Create.vue` & `Products/Edit.vue`
**Files:**
- Modify: `resources/js/Pages/Products/Create.vue`
- Create: `resources/js/Pages/Products/Edit.vue`

- [x] **Step 1:** Build Category Profile resolver (inherits from parent category if subcategory has blank profile) to dynamically set:
  - `show_fabric_spec` (hide Fabric selector when false)
  - `variant_dimension_label` (e.g. `Size`, `Capacity`, `Model / Spec`)
  - `default_uom`, `default_hsn_code`, `default_gst_rate`
- [x] **Step 2:** Add **Auto-Generate SKU** button, Optional **Product Photo** upload with preview, and neutral multi-category placeholders.
- [x] **Step 3:** Replace always-open Variants & Bulk Pricing blocks with clean **Optional Toggles** (collapsed by default for simple products) + allow free-text OR master dropdown selection for variant dimension.
- [x] **Step 4:** Build `Products/Edit.vue` reusing the same clean, dynamic 3-step UX.

---

### Task 5.5: Upgrade `Products/Index.vue` Catalog Cards
**Files:**
- Modify: `resources/js/Pages/Products/Index.vue`

- [x] **Step 1:** Show product thumbnail image (when uploaded), Active/Inactive status badge & filter, and 1-click **Edit**, **Clone**, and **Activate/Deactivate** actions on every card.
- [x] **Step 2:** Run Wave 2 5-Step Verification (`php artisan test`, `system:verify`, `npm run build`).

---

## Wave 3: Simplified Masters Hub (`Masters/Index.vue`) & Final Verification

### Task 5.6: Redesign `Masters/Index.vue` into 4 Plain-English Groups
**Files:**
- Modify: `resources/js/Pages/Masters/Index.vue`
- Modify: `resources/js/Components/AppSidebar.vue` (change `"8 Pillars"` badge to `"Setup"` or `"4 Groups"`)

- [x] **Step 1:** Reorganize the 18 master tabs from 8 technical pillars into **4 intuitive business groups**:
  1. **Sales & Leads** (Sources, Pipeline Stages, Industries, Lost Reasons, WhatsApp Templates)
  2. **Products & Pricing** (Categories link, Sizes/Capacities, Colors, Fabrics, UOMs, GST/HSN Slabs)
  3. **Production & Dispatch** (Production Stages, Job-Work Vendors, Dispatch Methods, Packaging Types, Warehouses)
  4. **Billing & Banking** (Bank Accounts, Payment Modes, Quotation Terms Presets)
- [x] **Step 2:** Add a clear **"Where this is used & Why"** guide banner at the top of every tab, plus a `"Pre-configured — Edit only if needed"` vs `"Customize Anytime"` badge.

---

### Task 5.7: Final 5-Step Verification & Chrome Browser E2E Check
**Files:**
- Modify: `app/Console/Commands/VerifySystemIntegrityCommand.php` (add `/products/1/edit` check if product exists)
- Modify: `planning/TASKS.md`, `planning/PROGRESS.md`

- [x] **Step 1:** Run full **5-Step Verification Protocol**:
  1. `php artisan migrate:status` (0 pending on `unique_crm`)
  2. `php artisan test` (100% pass rate)
  3. `php artisan system:verify` (all tables, queries, live HTTP routes, 0 Devanagari)
  4. `npm run build` (0 Vite/Vue errors)
  5. Live Google Chrome E2E verification on `/products/categories`, `/products/create` (testing both Apparel & Non-Apparel categories), `/products/{id}/edit`, and `/masters`.
