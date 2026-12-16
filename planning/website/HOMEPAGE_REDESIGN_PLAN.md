# Homepage Redesign & Existing Pages Polish Plan — `uniqueworldmart.com`

> **Source Audit:** [ui_ux_redesign_and_competitor_audit_report.md](file:///Users/sujeetsalunke/.gemini/antigravity/brain/8c09573d-a5ce-4d87-ad1b-998e31af9793/ui_ux_redesign_and_competitor_audit_report.md)  
> **Design Rules:** [UI_UX_DESIGN_SYSTEM.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/UI_UX_DESIGN_SYSTEM.md)  
> **Pre-Redesign Backup:** [pre-redesign-2026-12-15/RESTORE.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/backups/pre-redesign-2026-12-15/RESTORE.md)  
> **Task List:** [HOMEPAGE_REDESIGN_TASKS.md](file:///Users/sujeetsalunke/Sites/unique/planning/website/HOMEPAGE_REDESIGN_TASKS.md)

---

## 1. Objective
Transform `uniqueworldmart.com` from a repetitive multi-grid layout (`page-cro` **66/100**) into a **human-crafted, high-converting B2B Corporate Gifting Storefront** benchmarked against 10 Indian & Global leaders (PrintStop, OffiNeeds, Vistaprint, Consortium Gifts, Printland, Merchology, Swag.com, CustomInk, BlinkSwag, Loop & Tie), while polishing all 9 existing catalog/discovery pages.

## 2. Target 7-Section Homepage Architecture (`/`)
1. **Header:** Sticky `UniqueStripe` + clean navigation (`Categories`, `By Budget`, `All Products`, `Catalogs`, `About`, `Contact`), `SearchBar`, `Get Quote (N)`.
2. **Split Editorial Hero:** Left value prop (`H1`) + Red/Green CTAs + 3 B2B metrics (`25+ MOQ`, `24-Hr Mockup`, `100% GST`); Right 16:10 CRM Banner Image Slider.
3. **Client Logo Trust Strip:** Seeded corporate client logos immediately below the hero for instant credibility.
4. **Shop by Category Strip (6 Photo Tiles):** Clean 3:2 category photography with product count badges.
5. **Interactive Tabbed Product Showcase (`All` | `Apparel` | `Drinkware` | `Bags & Kits`):** Buyers filter and `Quick Enquire` directly on `/`.
6. **4×2 Budget Grid & Occasion Pills:** Clean `grid-cols-2 sm:grid-cols-4` budget cards (`Under ₹50` to `Above ₹1,000`) + Occasion chips.
7. **Consolidated Branding, 4-Step Process, Testimonials & Custom Sourcing Desk:** Single cohesive editorial section (replacing 3 separate stacked grids) + Procurement Testimonials + Custom Sourcing Callout + Eager-loaded Footer.

## 3. Existing Pages Polish Scope (`/products`, `/categories`, `/budget`, `/occasions`, `/industries`, `/search`)
- `/products`: Active filter chips (`Clear X`) above grid.
- `/categories`: Category banner thumbnail on each parent card.
- `/categories/[slug]`: Category banner header when `banner_url` is present.
- `/budget/[band]`: Quick sibling budget-slab switcher pills at top.
- `/occasions/[slug]`: Sort dropdown (`Popular`, `Price Low–High`, `Lowest MOQ`).
- `/industries/[slug]`: Industry-mapped category/tag filtering instead of unfiltered catalog fallback.
- `/search`: Inline search refinement bar at top of results page.
- `Footer`: `loading="eager"` on footer logo to eliminate `300ms` lazy-decode false positives.

## 4. Rollback Guarantee
All pre-redesign files are preserved in `planning/website/backups/pre-redesign-2026-12-15/`. Restoring takes one command without affecting CRM data or Phase 1–6 backend logic.
