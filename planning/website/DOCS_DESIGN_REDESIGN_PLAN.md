# `docs/design/` Brand Asset & Multi-Page Redesign Plan

> **Source Prototypes:** `docs/design/unique_world_*_redesign/code.html`  
> **Design System:** [UI_UX_DESIGN_SYSTEM.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/UI_UX_DESIGN_SYSTEM.md) (§5)  
> **Status:** Planned — Ready for Approval

---

## 1. Overview of `docs/design/` Prototypes

| Prototype Folder | Target Route(s) | Key Structure in Prototype |
| :--- | :--- | :--- |
| `unique_world_home_redesign` | `/` | Shared Top Utility Bar + App Shell Header, Hero, Trusted Corporate Clients, Shop by Merchandise Category, 6-Card Featured Grid, Per-Unit Budget & Occasion Band, Built for Corporate Procurement Teams (4-Step + Branding + Custom Hamper CTA), Testimonials, Dark Footer (`#1C1E20`) |
| `unique_world_catalog_redesign` | `/products`, `/categories/[slug]`, `/budget/[band]`, `/occasions/[slug]` | Page Header + Searchbar, Quick Category Pills, Left Filter Sidebar (Sort By, Category, Gifting Occasion, Per-Unit Budget ₹, Maximum MOQ, Custom Logo Branding Only, Reset/Apply), 8-Item Catalog Grid + Empty State |
| `unique_world_product_detail_redesign` | `/products/[slug]` | 2-Column Product Detail Split, Bulk Volume Pricing Tiers (Excl. GST), Logo Branding Method selector, Specifications table, Action Bar, "Pair in an Employee Welcome Kit" Related Gifts |
| `unique_world_bulk_branding_redesign` | `/bulk-branding` (or `/quote`) | Page Header, 4-Step Bulk Ordering Workflow, In-House Branding Capabilities, Procurement Assurance Strip, Custom Quote Form |

---

## 2. Brand Asset Redesign Tasks (`BRAND-001` – `BRAND-006`)

- [ ] **BRAND-001**: Switch Next.js Google Font loading in `website/src/app/layout.tsx` & `globals.css` to **Figtree** (`400, 500, 600, 700`) with CSS variables matching `docs/design/` (`--font-figtree`).
- [ ] **BRAND-002**: Add semantic brand tokens in `website/src/app/globals.css` (`@theme` / CSS vars):
  - Carbon & Surfaces: `--color-primary: #121316`, `--color-ink: #181A1C`, `--color-ink-2: #66686D`, `--color-surface-2: #F3F5F7`, `--color-line: #E2E4E7`, `--color-inverse: #1C1E20`.
  - Brand Quad + Softs: `brand-red` (`#D32027` / `#FDECEC`), `brand-blue` (`#0077B6` / `#E6F4FA`), `brand-green` (`#159A49` / `#E8F7EE`), `brand-gold` (`#F5B800` / `#FFF8DB`).
- [ ] **BRAND-003**: Update `Button` (`website/src/components/ui/Button.tsx`) and `UniqueStripe` (`website/src/components/UniqueStripe.tsx`) to use `#D32027`, `#0077B6`, `#159A49`, `#F5B800`, and `10px`/`12px` radii (`rounded-[10px]` / `rounded-xl`).
- [ ] **BRAND-004**: Align `Header.tsx` with the Shared App Shell (`#1C1E20` utility bar, `#E2E4E7` borders, `#181A1C` nav links, `#159A49` Get Quote CTA, official `unique-world-logo.jpg`).
- [ ] **BRAND-005**: Align `Footer.tsx` with the Shared Dark Footer (`#1C1E20` inverse background, `#E2E4E7`/slate-800 dividers, official logo, 4-column layout).
- [ ] **BRAND-006**: Verify `docs/BRAND_ASSETS.md` / CRM Brand Asset settings match `#D32027`, `#0077B6`, `#159A49`, `#F5B800`, `#121316`.

---

## 3. Page-by-Page Redesign Tasks (`DESIGN-001` – `DESIGN-012`)

### 3.1 Homepage (`unique_world_home_redesign`)
- [ ] **DESIGN-001**: Update `HeroSlider.tsx` tokens to `#121316` / `#181A1C` ink, `#D32027` primary CTA, `#159A49` secondary CTA, `#F3F5F7` soft surfaces, and `Figtree` display scale (`48px/54px` desktop, `32px/38px` mobile).
- [ ] **DESIGN-002**: Update `ClientTrustStrip.tsx` & Category Strip (`page.tsx`) to use `#E2E4E7` borders and `#F3F5F7` hover/card surfaces.
- [ ] **DESIGN-003**: Update `ProductCard.tsx` & `TabbedProductShowcase.tsx` to match the 6-Card B2B Grid tokens (`#D32027` Quick Enquire, `#181A1C` active tab, `#E8F7EE` / `#0D632E` MOQ or savings tags).
- [ ] **DESIGN-004**: Update `BudgetOccasionBand.tsx`, `ProcurementTrustSection.tsx`, and `TestimonialsSection.tsx` to use `#F3F5F7` (`surface-2`), `#E2E4E7` (`line`), and `#F5B800` (`brand-gold` stars).

### 3.2 Catalog Page (`unique_world_catalog_redesign`)
- [ ] **DESIGN-005**: Update Catalog Page Header + Searchbar + Quick Category Pills (`website/src/app/products/page.tsx` and `/categories/[slug]`).
- [ ] **DESIGN-006**: Upgrade `FilterSidebar.tsx` to include Sort By, Category, Gifting Occasion, Per-Unit Budget (₹), Maximum MOQ, Custom Logo Branding Only toggle, and Reset/Apply actions matching `unique_world_catalog_redesign`.
- [ ] **DESIGN-007**: Update `CatalogGrid.tsx` empty state ("No matching corporate gifts found" + Clear Filters CTA) and responsive 8-item grid.

### 3.3 Product Detail Page (`unique_world_product_detail_redesign`)
- [ ] **DESIGN-008**: Align `ProductGallery.tsx` & Product Detail Split (`website/src/app/products/[slug]/page.tsx`) with `#F3F5F7` image stage and `#E2E4E7` thumbnails.
- [ ] **DESIGN-009**: Align `BulkCalculator.tsx` (Bulk Volume Pricing Excl. GST) and `BrandingConfigurator.tsx` (Logo Branding Method cards) with `brand-blue-soft` (`#E6F4FA`) active states and `brand-green-soft` (`#E8F7EE`) savings badges.
- [ ] **DESIGN-010**: Add/align "Pair in an Employee Welcome Kit" related products strip on PDP.

### 3.4 Bulk Ordering & Branding Page (`unique_world_bulk_branding_redesign`)
- [ ] **DESIGN-011**: Create/update dedicated `/bulk-branding` (and `/quote`) page matching `unique_world_bulk_branding_redesign/code.html` (4-Step Workflow + In-House Branding Capabilities + Procurement Assurance Strip + Custom Quote Form).
- [ ] **DESIGN-012**: Live Chrome Playwright verification (`1440×900` & `390×844`) across `/`, `/products`, `/products/[slug]`, and `/bulk-branding` (`0` broken images, `0` horizontal overflow, `Figtree` font loaded).
