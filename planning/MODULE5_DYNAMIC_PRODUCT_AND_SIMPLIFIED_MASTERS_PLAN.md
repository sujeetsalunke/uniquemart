# Module 5: Dynamic Category-Driven Product Management & Simplified Masters Hub — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Eliminate all hardcoded apparel assumptions from Product Management by introducing **Category Attribute Profiles** (metadata on `product_categories`), add full Product Edit / Clone / Photo Upload / Toggle Active capabilities, seed non-apparel sizes/capacities, and redesign the Unified Masters Hub into **4 plain-English business groups** with clear *"Where it is used"* guides so a first-time user understands the entire system effortlessly.

**Architecture:** Instead of hardcoding category names in Vue (`if category === 'Drinkware'`), `product_categories` stores four configuration attributes (`default_uom`, `show_fabric_spec`, `variant_dimension_label`, `default_hsn_code`, `default_gst_rate`). Any new category created by an admin in the future automatically drives `Products/Create.vue` and `Products/Edit.vue` with zero code changes. `ProductController` gains `edit`, `update`, `clone`, `toggleStatus`, and `product_media` primary photo upload, backed by dedicated `FormRequest` classes and tenant-scoped `Rule::unique` / `Rule::exists` validations.

**Tech Stack:** Laravel 12, PHP 8.3+, MySQL 8.0 (`unique_crm`), Inertia.js, Vue 3 (`<script setup>`), Tailwind CSS v4, PHPUnit 12.

---

## Global Constraints

- **Zero Marathi in Software:** 100% clean, plain English across all migrations, models, controllers, requests, routes, Blade/Vue views, and validation messages.
- **Zero Hardcoding on Category Names:** `Products/Create.vue` and `Edit.vue` must adapt purely from the selected Category's metadata (`show_fabric_spec`, `variant_dimension_label`, `default_uom`, `default_hsn_code`, `default_gst_rate`).
- **Backwards Compatibility:** Existing categories and products must seamlessly inherit safe defaults (`default_uom = 'PCS'`, `show_fabric_spec = false`, `variant_dimension_label = 'Size / Spec'`) without breaking existing quotes or orders.
- **Multi-Tenant Isolation:** Every `Rule::exists()` and `Rule::unique()` in `ProductController`, `ProductCategoryController`, and `StoreProductRequest` / `UpdateProductRequest` must scope by `company_id`.
- **Mandatory 5-Step Verification Protocol:** Every wave must pass: (1) Real MySQL `migrate --force`, (2) `php artisan test`, (3) `php artisan system:verify`, (4) `npm run build`, (5) Zero Devanagari check + live Chrome UI check.

## Review Focus (Edge Cases & Failure Modes)

1. **Subcategory Inheritance:** When a user selects a subcategory (e.g., `Sipper Bottles` under `Drinkware`), if the subcategory's profile fields are null, inherit cleanly from its `parent` category.
2. **Duplicate SKU Protection:** Creating or cloning a product with an existing `sku` in the same `company_id` must return a friendly validation error (`sku` already exists), never a SQL 500 error; updating a product must ignore its own ID in `Rule::unique`.
3. **Optional Variants Toggle:** When `has_variants = false` (standard single item like Diary, Pen, Gift Kit), `store()`/`update()` must cleanly save the product with 0 variants without requiring any variant fields.
4. **Non-Apparel Custom Variant Input:** When a user types a custom capacity/dimension (e.g. `10000mAh`, `750ml`, `15.6"`) instead of picking a `S/M/L/XL` size, it must save cleanly to `product_variants.size`.
5. **Product Edit & Variant Sync Safety:** Editing a product that is already referenced in `quotation_items` or `order_items` must update existing `product_variants` by `id` (never blindly deleting and recreating all rows) so existing quotation/order `variant_id` links remain intact.
6. **Inactive Product Filtering:** Deactivated products (`is_active = false`) must be excluded from `QuotationController::create()` and `OrderController::create()` dropdowns while remaining visible in `Products/Index.vue` under an "Inactive" filter.
7. **`masters_sizes.category_type` Enum Compatibility:** Alter `masters_sizes.category_type` from a restrictive `enum('apparel_adult','apparel_kids','footwear','free_size')` to `string(32)` (with SQLite-safe handling) so `capacity`, `dimension`, and `general` variant options save cleanly in both MySQL and SQLite.

---

## File Structure & Responsibility Map

### 1. Database & Seeders
- `database/migrations/2026_12_04_000002_add_dynamic_profile_to_product_categories_and_seed_capacities.php`:
  - Add `default_uom` (string 16, default `'PCS'`), `show_fabric_spec` (boolean, default `false`), `variant_dimension_label` (string 64, nullable, e.g. `'Size'`, `'Capacity'`, `'Dimension'`, `'Model / Spec'`), `default_hsn_code` (string 16, nullable), `default_gst_rate` (decimal 5,2, nullable), `is_kit` (boolean, default `false`) to `product_categories`.
  - Populate existing standard categories (`Apparel` → `show_fabric_spec = true, variant_dimension_label = 'Size'`; `Drinkware` → `show_fabric_spec = false, variant_dimension_label = 'Capacity'`; `Bags` → `show_fabric_spec = true, variant_dimension_label = 'Dimension / Size'`; `Stationery` → `show_fabric_spec = false, variant_dimension_label = 'Format / Size'`; `Gift Sets` → `default_uom = 'SET', is_kit = true, variant_dimension_label = null`).
  - Alter `masters_sizes.category_type` to `string(32)` and seed non-apparel entries (`350ml`, `500ml`, `750ml`, `1000ml`, `A5`, `A4`, `14 Inch`, `15.6 Inch`, `Standard`) under `capacity` / `dimension` / `free_size`.

### 2. Models & Validation
- `app/Models/ProductCategory.php`: Add new profile columns to `$fillable` & `$casts`.
- `app/Http/Requests/StoreProductRequest.php` & `app/Http/Requests/UpdateProductRequest.php`: Tenant-scoped validation for `sku`, `category_id`, `fabric_id`, `uom`, `photo` (`image|max:4096`), `variants`, `bulk_pricing`.

### 3. Controllers & Routes
- `app/Http/Controllers/ProductCategoryController.php`: Validate & persist `default_uom`, `show_fabric_spec`, `variant_dimension_label`, `default_hsn_code`, `default_gst_rate`, `is_kit` with `company_id`-scoped `parent_id`.
- `app/Http/Controllers/ProductController.php`:
  - `index()`: Load `media` + `variants` + `category.parent` + `fabric`.
  - `create()` & `store()`: Auto-SKU suggestion endpoint/prop, optional `photo` upload into `product_media`, `has_variants` optional handling.
  - `edit(Product $product)` & `update(UpdateProductRequest $request, Product $product)`: Full edit support for product fields, photo, variants, and bulk pricing.
  - `clone(Product $product)`: 1-click duplicate into `create` or immediate draft copy with `-COPY` SKU.
  - `toggleStatus(Product $product)`: Toggle `is_active`.
- `routes/web.php`: Register `/products/{product}/edit`, `PUT /products/{product}`, `POST /products/{product}/clone`, `POST /products/{product}/toggle-status`.

### 4. Frontend UI (Clean, Simple & 100% Dynamic)
- `resources/js/Pages/Products/Categories/Index.vue`: Add simple "Category Behavior Profile" fields in Add/Edit Category modal (Default UOM, Need Fabric Spec?, Variant Label, Default HSN & GST %).
- `resources/js/Pages/Products/Create.vue` & `resources/js/Pages/Products/Edit.vue`:
  - **Step 1 (What are you adding?):** Category selector drives form dynamically (inherits from parent if subcategory has no override). Shows Product Name, **Auto-Generate SKU** button, Optional Photo upload, MOQ, UOM (pre-filled), and **Fabric/Material** *only* when `activeProfile.show_fabric_spec` is true.
  - **Step 2 (Price & GST):** Purchase Cost, Selling Price, HSN Preset or Category default GST/HSN, Live Profit Margin.
  - **Step 3 (Optional Extras — Collapsed by default):**
    - Toggle 1: *"Does this product have multiple options (Color / {{ variantLabel }})?"* — allows picking from master OR typing any custom value (e.g. `500ml`, `10000mAh`, `XL`).
    - Toggle 2: *"Add Bulk Quantity Discounts?"*
- `resources/js/Pages/Products/Index.vue`: Display product thumbnail (if uploaded), Active/Inactive filter, **Edit**, **Clone**, and **Toggle Active** actions on each card.
- `resources/js/Pages/Masters/Index.vue`: Redesign from 8 confusing pillars into **4 Plain-English Business Groups** (*Sales & Leads*, *Products & Pricing*, *Production & Dispatch*, *Billing & Banking*) with a clear *"Where this is used & Why"* helper banner on every tab and *"Pre-configured"* vs *"Customize Anytime"* badges.

---

## Execution Waves

- **Wave 1 (Backend Foundation & Category Profiles):** Tasks 5.1 – 5.3 (Migration + Non-Apparel Sizes, `ProductCategoryController` + `Categories/Index.vue` profile UI, `StoreProductRequest`/`UpdateProductRequest` + `ProductController` Edit/Clone/Toggle/Photo).
- **Wave 2 (Dynamic Product Form & Catalog UI):** Tasks 5.4 – 5.5 (`Products/Create.vue`, `Products/Edit.vue`, `Products/Index.vue`).
- **Wave 3 (Simplified Masters Hub & Final Verification):** Tasks 5.6 – 5.7 (`Masters/Index.vue` 4-group redesign with plain-English guides + Comprehensive Tests + 5-Step Verification + Live Chrome Check).
