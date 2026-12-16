# Homepage Redesign & Existing Pages Polish — Micro-Task Tracker (`REDESIGN-001` – `REDESIGN-020`)

> **Rule:** Strictly **1 atomic task = 1 deliverable + 1 real verification check**. Complete and verify each task before marking `[x]`.  
> **Plan:** [HOMEPAGE_REDESIGN_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/HOMEPAGE_REDESIGN_PLAN.md)  
> **Backup:** [RESTORE.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/backups/pre-redesign-2026-12-15/RESTORE.md)

---

## Stage A: Seeded Social Proof & Shared Polish (`REDESIGN-001` – `REDESIGN-003`)

- [x] **[REDESIGN-001] Seed 6 Starter Corporate Client Logos in `WebsiteContentSeeder` & CRM Storage**
  - **Files:** `database/seeders/WebsiteContentSeeder.php`, `storage/app/public/website/clients/`
  - **Verify:** `GET /api/public/home` returns `clients` count >= 6 with valid `200` image URLs.

- [x] **[REDESIGN-002] Set `loading="eager"` on Footer Brand Logo in `Footer.tsx`**
  - **Files:** `website/src/components/Footer.tsx`
  - **Verify:** Chrome load check at `300ms` reports `broken_imgs: 0` on `/`.

- [x] **[REDESIGN-003] Remove Residual `font-mono` from `BrandingCapabilities.tsx`, `IndustryGrid.tsx`, and `Header.tsx`**
  - **Files:** `website/src/components/BrandingCapabilities.tsx`, `website/src/components/IndustryGrid.tsx`, `website/src/components/Header.tsx`
  - **Verify:** Zero `font-mono` classes on prose eyebrows or headings; `tsc --noEmit` passes.

---

## Stage B: Homepage (`/`) Redesign (`REDESIGN-004` – `REDESIGN-011`)

- [x] **[REDESIGN-004] Create `ClientTrustStrip.tsx` Component (Horizontal Client Logo Bar)**
  - **Files:** `website/src/components/ClientTrustStrip.tsx`
  - **Verify:** Renders grayscale-to-color client logos cleanly on `1440px` & `390px` with zero overflow.

- [x] **[REDESIGN-005] Create `TabbedProductShowcase.tsx` Client Component (`All` | `Apparel` | `Drinkware` | `Bags & Kits`)**
  - **Files:** `website/src/components/TabbedProductShowcase.tsx`
  - **Verify:** Clicking each tab filters visible `ProductCard` items immediately without page reload.

- [x] **[REDESIGN-006] Create `BudgetOccasionBand.tsx` with Clean `4×2` Budget Grid (`grid-cols-2 sm:grid-cols-4`)**
  - **Files:** `website/src/components/BudgetOccasionBand.tsx`
  - **Verify:** All 8 budget slabs (`Under ₹50` to `Above ₹1,000`) render in 2 balanced rows of 4 on desktop.

- [x] **[REDESIGN-007] Consolidate `BrandingCapabilities.tsx` + `WhyUniqueWorld.tsx` into Single Editorial `ProcurementTrustSection.tsx`**
  - **Files:** `website/src/components/ProcurementTrustSection.tsx`
  - **Verify:** Combines 4 branding methods, 4-step workflow, trust checklist, and custom sourcing callout without stacked grid fatigue.

- [x] **[REDESIGN-008] Update `TestimonialsSection.tsx` to Remove Duplicate Client Grid (Handled by `ClientTrustStrip`)**
  - **Files:** `website/src/components/TestimonialsSection.tsx`
  - **Verify:** Renders only Procurement Testimonials & Latest Blog Strip cleanly.

- [x] **[REDESIGN-009] Refine `HeroSlider.tsx` Image Slider Controls & Editorial Spacing**
  - **Files:** `website/src/components/HeroSlider.tsx`
  - **Verify:** Strictly 1 `H1`, Logo Red & Green CTAs, 16:10 image slider switches slides smoothly.

- [x] **[REDESIGN-010] Assemble Redesigned 7-Section Homepage in `website/src/app/page.tsx`**
  - **Files:** `website/src/app/page.tsx`
  - **Verify:** Page height reduced cleanly, 7 focused sections, `next build` succeeds.

- [x] **[REDESIGN-011] Chrome Visual & Responsive Audit of Redesigned Homepage (`1440×900` & `390×844`)**
  - **Files:** Screenshots in artifacts directory
  - **Verify:** `h1_count: 1`, `broken_imgs: 0`, `overflow_x: false`, tab switching verified live.

---

## Stage C: Existing Pages Polish (`REDESIGN-012` – `REDESIGN-018`)

- [x] **[REDESIGN-012] Add Active Filter Chips (`Clear X`) on `/products` (`CatalogGrid` / `products/page.tsx`)**
  - **Files:** `website/src/components/ActiveFilterChips.tsx`, `website/src/app/products/page.tsx`
  - **Verify:** Applied budget/category/MOQ filters show removable chips above product grid.

- [x] **[REDESIGN-013] Add Category Thumbnail Photos to `/categories` Directory Cards**
  - **Files:** `website/src/app/categories/page.tsx`
  - **Verify:** Each parent category card displays its `banner_url` image cleanly.

- [x] **[REDESIGN-014] Add Category Banner Header on `/categories/[slug]`**
  - **Files:** `website/src/app/categories/[slug]/page.tsx`
  - **Verify:** Displays category banner alongside `H1` and subcategory chips when `banner_url` exists.

- [x] **[REDESIGN-015] Add Sibling Budget-Slab Switcher Pills on `/budget/[band]`**
  - **Files:** `website/src/app/budget/[band]/page.tsx`
  - **Verify:** Clicking any of the 8 budget pills navigates cleanly with active highlight.

- [x] **[REDESIGN-016] Add Sort Selector on `/occasions/[slug]`**
  - **Files:** `website/src/app/occasions/[slug]/page.tsx`
  - **Verify:** Sort param (`popular`, `price_asc`, `moq_asc`) updates rendered order.

- [x] **[REDESIGN-017] Wire Industry-Relevant Category Filtering on `/industries/[slug]`**
  - **Files:** `website/src/app/industries/[slug]/page.tsx`
  - **Verify:** Each industry slug passes mapped category/keyword query to `getProducts()`.

- [x] **[REDESIGN-018] Add Inline Search Refinement Input on `/search`**
  - **Files:** `website/src/app/search/page.tsx`
  - **Verify:** Submitting inline search form navigates to `/search?q=<term>` while preserving `noindex, follow`.

---

## Stage D: Final Regression & Verification (`REDESIGN-019` – `REDESIGN-020`)

- [x] **[REDESIGN-019] Run Full Automated Checks (`tsc --noEmit`, `vitest run`, `next build`, `php artisan test`)**
  - **Verify:** 0 TypeScript errors, all Vitest & PHPUnit suites pass, `next build` exits `0`.

- [x] **[REDESIGN-020] Run 9-Route Live Chrome Verification (`1440×900` & `390×844`)**
  - **Verify:** All 9 routes return `200`, `h1_count: 1`, `broken_imgs: 0`, `overflow_desk: false`, `overflow_mob: false`.
