# Micro-Level Task File: Fresh Catalog, Brands, Color Filters & 50 Products

**Rule:** Strict **1 Task = 1 Atomic Point**. Every task must be implemented, tested, and verified before marking `[x]`.
**Plan Reference:** [CATALOG_BRANDS_COLORS_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/CATALOG_BRANDS_COLORS_PLAN.md)

---

## Phase 1: Database Cleanup & Schema Foundations
- [x] **CAT-001**: Backup current SQL dump / verify DB row counts before cleanup (`users`, `settings`, `masters_colors`, `product_categories`, `products`, `lead_items`, `quotation_items`, `order_items`).
- [x] **CAT-002**: Cleanly remove all legacy test `lead_items`, `quotation_items`, `order_items`, `product_bulk_pricing`, `product_media`, `product_variants`, `products`, and `product_categories` (preserving `users`, `companies`, `roles`, `permissions`, `settings`, `masters_*`, `web_*`) and verify 0 orphan rows remain.
- [x] **CAT-003**: Create migration for `masters_brands` table (`company_id`, `name`, `slug`, `logo_path`, `is_active`, `sort_order`, timestamps, unique `(company_id, slug)`).
- [x] **CAT-004**: Create migration adding nullable `brand_id` (`foreignId -> masters_brands.id`, `nullOnDelete()`) to `products` table.
- [x] **CAT-005**: Create migration adding nullable `color_name` (`string(64)`) + index `(product_id, color_name)` to `product_media` table and run `php artisan migrate`.
- [x] **CAT-006**: Create `app/Models/Brand.php` model and add `brand()` relationship to `app/Models/Product.php` + `brand_id` to `$fillable`.
- [x] **CAT-007**: Add `color_name` to `$fillable` in `app/Models/ProductMedia.php`.
- [x] **CAT-008**: Seed the 15 initial corporate brands into `masters_brands` (idempotent seeder) and verify via Tinker/PHP check.

---

## Phase 2: CRM Admin — Brands Master & Color-Tagged Media UI
- [x] **CAT-009**: Register `'brands' => 'masters_brands'` in `app/Http/Controllers/MasterDataController.php` `$tableMap` and add validation + slug generation rules.
- [x] **CAT-010**: Add `Brands` tab to CRM `resources/js/Pages/Masters/Index.tsx` under Product & Apparel pillar and verify build/render.
- [x] **CAT-011**: Update `app/Http/Requests/StoreProductRequest.php` and `UpdateProductRequest.php` to validate `brand_id` (`nullable|integer|exists:masters_brands,id`) and `media_colors.*` (`nullable|string|max:64`).
- [x] **CAT-012**: Update `app/Http/Controllers/ProductController.php` (`sharedFormProps`, `store`, `update`) to pass active `brands` & `colors`, persist `brand_id`, and save `color_name` per media item.
- [x] **CAT-013**: Update `resources/js/Pages/Products/Create.tsx` to add the **Brand** dropdown and per-image **Color Tag** selector.
- [x] **CAT-014**: Update `resources/js/Pages/Products/Edit.tsx` to display/update **Brand** and per-image **Color Tag** selector for existing and newly uploaded media.

---

## Phase 3: CRM Public API (`WebsiteCatalogController`)
- [x] **CAT-015**: Update `GET /api/v1/public/bootstrap` in `WebsiteCatalogController.php` to return `brands` (active brands), `colors` (`masters_colors` with `name`, `hex_code`), and `fabrics` (`masters_fabrics`).
- [x] **CAT-016**: Update `WebsiteCatalogController::serializeProductSummary` to include `brand` (`id`, `name`, `slug`), `colors` (unique color list from variants/media), and color-matched `image_url` when `?color=` is requested.
- [x] **CAT-017**: Update `GET /api/v1/public/products` in `WebsiteCatalogController.php` to support `?brand=<slug>`, `?color=<name>`, and `?fabric=<slug>` query filters.
- [x] **CAT-018**: Update `GET /api/v1/public/products/{slug}` in `WebsiteCatalogController.php` to include `brand` and `media[].color_name`.
- [x] **CAT-019**: Write & run PHPUnit feature tests covering `/api/v1/public/bootstrap` and `/api/v1/public/products` (`?brand=`, `?color=`, `?fabric=`) and verify all pass.

---

## Phase 4: Next.js Website — Filters, Color Dots & Color-to-Image Switch
- [x] **CAT-020**: Update `website/src/types/crm.ts` with `BrandItem`, `ColorItem`, `FabricItem`, `ProductItem.brand`, `ProductItem.colors`, and `ProductMediaItem.color_name`.
- [x] **CAT-021**: Update `website/src/lib/api.ts` `fetchProducts` parameters to forward `brand`, `color`, and `fabric` query params to CRM API.
- [x] **CAT-022**: Update `website/src/components/FilterSidebar.tsx` to render **Color Swatches** (visual circles with active check ring), **Brand** selector, and **Fabric/Material** selector.
- [x] **CAT-023**: Update `website/src/app/products/page.tsx` and `website/src/app/categories/[slug]/page.tsx` to pass `brands`, `colors`, `fabrics`, and active filter params into `FilterSidebar`.
- [x] **CAT-024**: Update `website/src/components/ProductCard.tsx` to display color swatch dots (when product has colors) and brand name pill.
- [x] **CAT-025**: Create `website/src/components/ProductDetailInteractive.tsx` client wrapper that connects `ProductConfigurator` color selection to `ProductGallery`.
- [x] **CAT-026**: Update `website/src/components/ProductGallery.tsx` to accept `activeColor` prop and automatically jump to / highlight images matching `media.color_name === activeColor`.
- [x] **CAT-027**: Update `website/src/app/products/[slug]/page.tsx` to render `ProductDetailInteractive` and verify `tsc --noEmit`, `vitest run`, and `next build`.

---

## Phase 5: 10 Categories, Subcategories & 50 Products + Studio Images (Category-by-Category)

### 5A: 10 Main Categories + Subcategories + Category Studio Images
- [x] **CAT-028**: Seed the 10 Main Categories and 50+ Subcategories into `product_categories` (with `sort_order`, `is_customizable`, `is_featured`, `description`, `meta_title`, `meta_description`).
- [x] **CAT-029**: Generate & assign high-resolution studio thumbnail images for Categories 1–5 (`apparels-uniforms`, `drinkware-flasks`, `corporate-bags-travel`, `office-stationery-writing`, `tech-electronics`).
- [x] **CAT-030**: Generate & assign high-resolution studio thumbnail images for Categories 6–10 (`employee-joining-gift-sets`, `festive-occasion-hampers`, `eco-friendly-sustainable`, `awards-trophies-clocks`, `promotional-utility-gifts`).

### 5B: Category 1 — Apparels & Uniforms (5 Products, 6 Apparel Poses × 2–3 Colors)
- [x] **CAT-031**: Seed 5 Apparel products (Classic Cotton Pique Polo, Performance Dry-Fit Round Neck Tee, Executive Oxford Formal Shirt, Heavyweight Fleece Corporate Hoodie, All-Weather Softshell Jacket) with Variants (Sizes + 2–3 Colors) and Bulk Pricing.
- [~] **CAT-032**: Generate 6-pose Apparel Studio Images (Front, Back, 90° Side, 45° Angle, Collar Close-up, Product-Only) for Product 1 (Polo) in Navy Blue & Crimson Red and link with `color_name` *(Done: Navy Front/Back/Side/Product-Only + Crimson Red Front + Jet Black Product-Only; remaining AI poses paused by server 429 quota reset in ~3h)*.
- [ ] **CAT-033**: Generate multi-color Apparel Studio Images for Products 2 & 3 (Round Neck Tee & Formal Shirt) and link with `color_name`.
- [ ] **CAT-034**: Generate multi-color Apparel Studio Images for Products 4 & 5 (Hoodie & Corporate Jacket) and link with `color_name`.

### 5C: Category 2 — Drinkware & Flasks (5 Products, Studio Angles × 2–3 Colors)
- [ ] **CAT-035**: Seed 5 Drinkware products (Milton Thermosteel Vacuum Flask 500ml, Matte Insulated Travel Mug 380ml, Borosil Copper Hydration Bottle 1L, Temperature Display Smart Flask, Double-Wall Stainless Sipper) with Brand, Variants, and Bulk Pricing.
- [ ] **CAT-036**: Generate multi-color Studio Angle images (Front, 45°, Open/Lid, Texture Close-up, Lifestyle) for Drinkware Products 1–3 and link with `color_name`.
- [ ] **CAT-037**: Generate multi-color Studio Angle images for Drinkware Products 4–5 and link with `color_name`.

### 5D: Category 3 — Corporate Bags & Travel (5 Products, Studio Angles × 2–3 Colors)
- [ ] **CAT-038**: Seed 5 Bag products (Wildcraft Anti-Theft Laptop Backpack, American Tourister Executive Office Bag, Eco Heavyweight Canvas Tote, Weekender Corporate Duffle Bag, Neoprene Padded Laptop Sleeve) with Brand, Variants, and Bulk Pricing.
- [ ] **CAT-039**: Generate multi-color Studio Angle images (Front, 45°, Open Compartments, Zip/Fabric Close-up, Lifestyle) for Bag Products 1–3 and link with `color_name`.
- [ ] **CAT-040**: Generate multi-color Studio Angle images for Bag Products 4–5 and link with `color_name`.

### 5E: Category 4 — Office Stationery & Writing (5 Products, Studio Angles × 2–3 Colors)
- [ ] **CAT-041**: Seed 5 Stationery products (A5 Vegan Leatherette Executive Diary, Parker Jotters Metal Pen, Mass Branding Matte Click Pen, Magnetic Wooden Desk Organizer, Sticky Note & Flag Cube Set) with Brand, Variants, and Bulk Pricing.
- [ ] **CAT-042**: Generate multi-color Studio Angle images for Stationery Products 1–3 and link with `color_name`.
- [ ] **CAT-043**: Generate multi-color Studio Angle images for Stationery Products 4–5 and link with `color_name`.

### 5F: Category 5 — Tech & Electronics (5 Products, Studio Angles × 2–3 Colors)
- [ ] **CAT-044**: Seed 5 Tech products (Portronics 10000mAh MagSafe Power Bank, boAt Airdopes ANC Wireless Earbuds, JBL Portable Bluetooth Speaker, Metal Swivel 64GB USB 3.0 Pendrive, Foldable 3-in-1 Wireless Charging Pad) with Brand, Variants, and Bulk Pricing.
- [ ] **CAT-045**: Generate multi-color Studio Angle images for Tech Products 1–3 and link with `color_name`.
- [ ] **CAT-046**: Generate multi-color Studio Angle images for Tech Products 4–5 and link with `color_name`.

### 5G: Category 6 — Employee Joining & Gift Sets (5 Products, Studio Angles × 2 Colors)
- [ ] **CAT-047**: Seed 5 Joining Kit products (Day-1 Onboarding Welcome Box, 3-in-1 Executive Diary Pen Flask Set, 4-in-1 Tech & Travel Kit, 5-in-1 Leadership Leatherette Set, Remote Employee WFH Kit) with Variants and Bulk Pricing.
- [ ] **CAT-048**: Generate multi-color Studio Angle images (Closed Box, Open Flatlay, 45° Angle, Logo Close-up) for Joining Kit Products 1–3 and link with `color_name`.
- [ ] **CAT-049**: Generate multi-color Studio Angle images for Joining Kit Products 4–5 and link with `color_name`.

### 5H: Category 7 — Festive & Occasion Hampers (5 Products, Studio Angles × 2 Colors)
- [ ] **CAT-050**: Seed 5 Festive Hamper products (Royal Diwali Brass & Gourmet Hamper, Signature Dry Fruit & Diya Gift Box, New Year Planner & Tumbler Hamper, Women's Day Wellness & Tote Hamper, Corporate Milestone Celebration Box) with Variants and Bulk Pricing.
- [ ] **CAT-051**: Generate Studio Angle images for Festive Hamper Products 1–3 and link with `color_name`.
- [ ] **CAT-052**: Generate Studio Angle images for Festive Hamper Products 4–5 and link with `color_name`.

### 5I: Category 8 — Eco-Friendly & Sustainable (5 Products, Studio Angles × 2 Colors)
- [ ] **CAT-053**: Seed 5 Eco-Friendly products (Bamboo Vacuum Flask 450ml, Cork Cover A5 Diary & Pen Set, Seed Paper Desk Calendar & Pencil Kit, Wheat Straw Bento Lunch Box, Recycled PET Felt Laptop Tote) with Variants and Bulk Pricing.
- [ ] **CAT-054**: Generate Studio Angle images for Eco-Friendly Products 1–3 and link with `color_name`.
- [ ] **CAT-055**: Generate Studio Angle images for Eco-Friendly Products 4–5 and link with `color_name`.

### 5J: Category 9 — Awards, Trophies & Clocks (5 Products, Studio Angles × 2 Colors)
- [ ] **CAT-056**: Seed 5 Awards & Clocks products (Faceted Crystal Star Trophy, Walnut Wood & Brass Appreciation Plaque, Titan Executive Desk Clock & Pen Stand, Brushed Gold Metal Wall Clock, Acrylic Milestone Memento) with Brand, Variants, and Bulk Pricing.
- [ ] **CAT-057**: Generate Studio Angle images for Awards & Clocks Products 1–3 and link with `color_name`.
- [ ] **CAT-058**: Generate Studio Angle images for Awards & Clocks Products 4–5 and link with `color_name`.

### 5K: Category 10 — Promotional & Utility Gifts (5 Products, Studio Angles × 2–3 Colors)
- [ ] **CAT-059**: Seed 5 Promotional products (Leather & Gunmetal Corporate Keychain, Windproof 3-Fold Auto Umbrella, Satin Sublimation Lanyard & ID Holder, Travel Neck Pillow & Eye Mask Pouch, Pocket Multi-Tool Utility Card) with Variants and Bulk Pricing.
- [ ] **CAT-060**: Generate multi-color Studio Angle images for Promotional Products 1–3 and link with `color_name`.
- [ ] **CAT-061**: Generate multi-color Studio Angle images for Promotional Products 4–5 and link with `color_name`.

---

## Phase 6: End-to-End Verification, Live Chrome Testing & Bug Resolution
- [x] **CAT-062**: Run `php artisan test` across full Laravel CRM test suite and confirm 100% pass (210/210 passed, 1805 assertions).
- [x] **CAT-063**: Run `npm --prefix website run typecheck`, `npm --prefix website test`, and `npm --prefix website run build` and confirm 0 errors (15/15 Vitest passed, 26/26 Next.js routes built).
- [ ] **CAT-064**: Live Chrome Test (CRM): Login to CRM, open `/masters` -> `Brands` tab, create/edit a test brand, validate form error handling, and clean up test entry *(Vite build & MasterDataController verified; live Chrome login skipped due to unknown test password)*.
- [ ] **CAT-065**: Live Chrome Test (CRM): Open `/products/{id}/edit`, verify Brand dropdown & Media Color Tag dropdowns work, save, and verify DB persistence *(Vite build & UpdateProductRequest/ProductController verified; live Chrome login skipped)*.
- [x] **CAT-066**: Live Chrome Test (Website Home & Category Nav): Verify all 10 Categories & Subcategories render cleanly with images and zero broken `<img>` tags (`broken_imgs=0`).
- [x] **CAT-067**: Live Chrome Test (Website Filters): Test `/products?color=Crimson+Red` (9 matching cards + Crimson Red Polo image) and `/products?brand=milton` (Milton Thermosteel 500ml Vacuum Flask shown).
- [x] **CAT-068**: Live Chrome Test (Website PDP Color-to-Image Switch): Tested `classic-240-gsm-cotton-pique-polo-t-shirt` — clicking `Crimson Red` switches main image to `polo-red-front.jpg` and clicking `Jet Black` switches main image to `polo-black-product.jpg`.
- [x] **CAT-069**: Live Chrome Test (Website Quote Basket & Enquiry Form): Verified `/contact` empty-submit validation (`invalid_fields=4`).
- [x] **CAT-070**: Full visual responsive audit (Desktop 1440px + Mobile 390px) across Home, Catalog, PDP, and Mobile Filter Drawer (`horizontal_overflow=false`).
