# Master Plan: Fresh Corporate Gifting Catalog, Brands Master, Color Filters & 50-Product Studio Image Suite

**Created:** 2026-12-23
**Status:** Ready for Phase-by-Phase Execution
**Scope:** Laravel CRM (`app/`, `database/`, `resources/js/`) + Next.js Website (`website/src/`) + 10 Categories + 50 Products + Multi-Color Studio Photography

---

## 1. Strategic Objectives
1. **Clean Slate Catalog:** Remove all legacy/demo catalog and test transaction items (`product_categories`, `products`, `product_variants`, `product_media`, `product_bulk_pricing`, `lead_items`, `quotation_items`, `order_items`) while **preserving `users`, `companies`, `roles`, `permissions`, `settings`, `masters_colors`, `masters_fabrics`, `masters_sizes`, `masters_industries`, `web_banners`, `web_clients`, `web_testimonials`, `web_faqs`, `web_blogs`, and `web_city_pages`**.
2. **Brands Master & Product Linking:** Add `masters_brands` table, CRM Masters `Brands` tab, and `brand_id` selector in CRM Product Create/Edit forms.
3. **Color-to-Image Variant Mapping:** Add `product_media.color_name` (nullable string) so CRM admins can tag each uploaded/generated product photo with a color name (e.g., `Navy Blue`, `Crimson Red`, `Jet Black`), enabling:
   - **Color Filter** on `/products?color=Navy+Blue` showing matching products (and displaying the matching colored product image!).
   - **Color Swatch Click → Image Switch** on Product Detail Page (`/products/[slug]`) so clicking a color swatch immediately switches the main gallery image to that color's photo.
4. **10 Main Categories + Subcategories:** Synthesized from Kapoor Brothers, OffiNeeds, and B2B corporate gifting standards.
5. **50 Real Corporate Products (Min 5 per Category) with Multi-Color Studio Photography:**
   - **Apparel products** use the 6-pose studio catalogue prompt suite (1. Front Model, 2. Back Model, 3. 90° Side Model, 4. 45° Three-Quarter Model, 5. Collar & Fabric Close-up, 6. Product Only) across 2–3 colors.
   - **Non-Apparel products** (Drinkware, Bags, Stationery, Tech, Kits, Hampers, Eco, Awards, Utility) use the 5-angle Studio Photography suite (1. Front Hero Product-Only, 2. 45° Three-Quarter Angle, 3. Open / Inside / Functional View, 4. Close-up Texture & Branding Zone, 5. Executive Desk / Lifestyle View) across 2–3 colors.

---

## 2. Architecture & Schema Changes

### 2.1 New Table: `masters_brands`
- `id` (bigint PK)
- `company_id` (foreignId -> `companies.id`)
- `name` (string 100)
- `slug` (string 120)
- `logo_path` (string 255, nullable)
- `is_active` (boolean, default true)
- `sort_order` (integer, default 0)
- `timestamps`
- Unique index: `(company_id, slug)`

### 2.2 Alter Table: `products`
- Add `brand_id` (nullable `foreignId` -> `masters_brands.id`, `nullOnDelete()`) after `category_id`.

### 2.3 Alter Table: `product_media`
- Add `color_name` (nullable string 64) after `file_type`.
- Index: `(product_id, color_name)`.

---

## 3. Initial Brands List (`masters_brands`)
1. **Unique World** (In-House Signature Line)
2. **Milton** (Drinkware & Flasks)
3. **Cello** (Drinkware & Bottles)
4. **Borosil** (Glass & Insulated Drinkware)
5. **Wildcraft** (Backpacks & Travel)
6. **American Tourister** (Luggage & Laptop Bags)
7. **Samsonite** (Executive Travel & Briefcases)
8. **boAt** (Audio & Wearables)
9. **Portronics** (Tech Accessories & Power)
10. **JBL** (Premium Audio)
11. **Noise** (Smartwatches & Audio)
12. **Parker** (Executive Writing Instruments)
13. **Cross** (Luxury Pens & Gift Sets)
14. **Titan** (Clocks & Executive Accessories)
15. **Victorinox** (Utility & Corporate Travel)

---

## 4. Final 10 Categories & Subcategories

| # | Main Category | Slug | Subcategories (5–6 each) |
|---|---|---|---|
| 1 | **Apparels & Uniforms** | `apparels-uniforms` | Polo T-Shirts, Round Neck T-Shirts, Corporate Formal Shirts, Hoodies & Sweatshirts, Corporate Jackets, Caps & Headwear |
| 2 | **Drinkware & Flasks** | `drinkware-flasks` | Vacuum Flasks & Thermosteel, Ceramic & Travel Mugs, Sports Sippers, Copper Bottles, Gift Tumblers |
| 3 | **Corporate Bags & Travel** | `corporate-bags-travel` | Laptop Backpacks, Eco Jute & Tote Bags, Duffle & Travel Bags, Laptop Sleeves & Folios, Messenger Bags |
| 4 | **Office Stationery & Writing** | `office-stationery-writing` | Executive Diaries & Notebooks, Metal & Premium Pens, Mass Gifting Plastic Pens, Desk Organizers, Sticky Notes & Cubes |
| 5 | **Tech & Electronics** | `tech-electronics` | Power Banks, Wireless Earbuds & Speakers, Pendrives & USB Hubs, Wireless Chargers & Docks, Smart Gadgets |
| 6 | **Employee Joining & Gift Sets** | `employee-joining-gift-sets` | New Joinee Welcome Kits, 3-in-1 Executive Gift Sets, 4-in-1 & 5-in-1 Gift Sets, Leatherette Gift Sets |
| 7 | **Festive & Occasion Hampers** | `festive-occasion-hampers` | Diwali Gift Hampers, New Year & Anniversary Kits, Gourmet & Dry Fruit Boxes, Women's Day & Appreciation Gifts |
| 8 | **Eco-Friendly & Sustainable** | `eco-friendly-sustainable` | Seed Paper & Bamboo Stationery, Cork & Recycled Products, Sustainable Welcome Kits, Wheat Straw Drinkware |
| 9 | **Awards, Trophies & Clocks** | `awards-trophies-clocks` | Crystal Trophies, Wooden & Metal Plaques, Desk & Wall Clocks, Acrylic Mementos |
| 10 | **Promotional & Utility Gifts** | `promotional-utility-gifts` | Metal & Leather Keychains, Umbrellas & Rainwear, Lanyards & ID Badges, Car & Travel Utilities |

---

## 5. CRM Admin, API & Website Integration

### 5.1 CRM Backend & Inertia UI
- `app/Models/Brand.php`: Model for `masters_brands` with `company()` and `products()` relationships.
- `MasterDataController.php`: Register `'brands' => 'masters_brands'` in `$tableMap`, add validation rules for `brands`, and handle `slug` auto-generation.
- `resources/js/Pages/Masters/Index.tsx`: Add `Brands` tab under Product & Apparel pillar with Name, Slug, Active toggle, Sort Order.
- `ProductController.php`, `StoreProductRequest.php`, `UpdateProductRequest.php`: Accept/validate `brand_id`, pass `brands` & `colors` to `Products/Create.tsx` and `Products/Edit.tsx`, and save `color_name` on `ProductMedia` rows.
- `resources/js/Pages/Products/Create.tsx` & `Edit.tsx`: Add **Brand** dropdown and per-image **Color Tag** dropdown (populated from `masters_colors`) on media rows.

### 5.2 Public API (`WebsiteCatalogController.php`)
- `GET /api/v1/public/bootstrap`: Include `brands` (active brands with product counts), `colors` (from `masters_colors` with `name` and `hex_code`), and `fabrics` (from `masters_fabrics`).
- `GET /api/v1/public/products`:
  - `?brand=<slug>`: Filter by `brand_id`.
  - `?color=<name>`: Filter products having either a `product_variants.color` OR `product_media.color_name` matching `<name>`, and prioritize returning that color's `image_url` in the product summary!
  - `?fabric=<slug>`: Filter by `fabric_id`.
- `GET /api/v1/public/products/{slug}`: Include `brand` object and `media[].color_name`.

### 5.3 Next.js Website (`website/src/`)
- `website/src/types/crm.ts`: Add `BrandItem`, `ColorItem`, `FabricItem`, `ProductMediaItem.color_name`, `ProductItem.brand`.
- `website/src/components/FilterSidebar.tsx`: Add **Color Swatches** (visual circular swatches with tooltip & active ring), **Brand** filter list/dropdown, and **Fabric/Material** filter.
- `website/src/components/ProductCard.tsx`: Render subtle color dots row when product has multiple colors, plus brand badge if non-generic.
- `website/src/components/ProductDetailInteractive.tsx` (Client Wrapper): Coordinate `ProductConfigurator` (`VariantSelector` color click) with `ProductGallery` so clicking a color swatch filters/switches the displayed gallery image to the matching `color_name` photo.

---

## 6. Image Generation Rules (Mandatory Plain-Surface Standard)
- **Zero Dummy Text / Zero AI Gibberish:** Every generated product and category/subcategory studio photo MUST have a **100% plain, blank, unbranded surface** — NO fake company names, NO unreadable AI-generated text, NO random brand tags, NO neck labels with gibberish, and NO watermarks.
- **Background & Framing:** Pure solid seamless white/light-studio background (`#FFFFFF`), softbox lighting, subtle natural ground shadow, 1024×1024 square aspect ratio.
- **Negative Prompt Enforcement:** Always apply weighted negative tokens `(text:1.6), (letters:1.6), (words:1.6), (typography:1.6), (logo:1.6), (brand name:1.6), (label:1.5), (tag:1.5), (engraving:1.5), (watermark:1.6), (gibberish:1.6)` in ComfyUI (`RealVisXL_V4.0_Lightning`).

---

## 7. Verification & Testing Strategy
1. **PHPUnit / Artisan:** Migration verification, API unit/feature tests for `/bootstrap` and `/products?color=&brand=&fabric=`.
2. **Frontend Static & Unit:** `npm --prefix website run typecheck` (0 errors), `npm --prefix website test` (Vitest passing), `npm --prefix website run build` (0 build errors).
3. **Live Chrome Playwright Verification:**
   - Open CRM (`/masters`, `/products/create`, `/products/{id}/edit`), fill forms, create/edit a product with Brand + Color-tagged Media, and verify validation & persistence.
   - Open Website (`/products`, `/products?color=Navy+Blue`, `/products?brand=milton`, `/products/[slug]`), click color swatches, verify image switching, verify quote basket & enquiry submission, and inspect mobile + desktop layouts for visual bugs/gaps.
