# UI/UX Design System — `uniqueworldmart.com`

> **Aesthetic Direction:** **Clean Editorial Corporate Luxury** (Selected by User)  
> **Skills Applied:** `frontend-design`, `web-design-guidelines`, `ux-flow`, `page-cro`, `ui-a11y`  
> **DFII Score:** `(Impact 4.5 + Fit 5 + Feasibility 5 + Performance 4.5) - Consistency Risk 1.5 = 17.5 -> Clamped High-Confidence Execution`

---

## 1. Visual Thesis & Anti-Patterns
We are building a **high-trust B2B Corporate Gifting & Apparel Merchandise Studio** tailored to HR Directors, Procurement Heads, and Marketing Managers — **not** a cluttered discount marketplace or generic Bootstrap/AI card grid.

### Strictly Forbidden (Anti-Patterns)
- ❌ Generic dark-blue/purple AI gradients, neon glows, or floating blob backgrounds.
- ❌ Cluttered 6-badge product cards with `NEW! HOT! SALE! 50% OFF!` ribbons.
- ❌ Giant unpaginated grids (`148` images on one page like Kapoor Brothers).
- ❌ Raw unstyled HTML `<select>` or cramped `12px` tables on mobile.
- ❌ Hiding MOQ or forcing registration before viewing product specs.

### Design Principles
- ✅ **Generous Whitespace & Editorial Precision:** Crisp `#FFFFFF` and `#F8FAFC` (Slate-50) canvas so product photography and custom branding mockups are the hero.
- ✅ **Unique World 4-Color Signature Restraint:** Use the CRM's 4 brand colors purposefully (`UniqueStripe` 4-color accent bar in header/footer + semantic accents):
  - **Primary Brand Action / Trust:** `#0284C7` (Sky-600 — CTAs, active filters, links)
  - **Urgency / Festival Accent:** `#DC2626` (Red-600 — limited highlight tags, error states)
  - **Success / Confirmed / Savings:** `#16A34A` (Green-600 — bulk tier savings, WhatsApp CTA, stock/verified badges)
  - **Warning / Sample / Highlights:** `#F59E0B` (Amber-500 — bestseller star, sample request highlight)
  - **Ink & Surfaces:** `#0F172A` (Slate-900 headings), `#334155` (Slate-700 body), `#64748B` (Slate-500 metadata), `#E2E8F0` (Slate-200 hairline borders).

---

## 2. Typography & Hierarchy
- **Display / Headings (`font-heading`):** `Plus Jakarta Sans` (weights `600, 700, 800`, tight tracking `-0.02em`).
- **Body / UI (`font-sans`):** `Inter` (weights `400, 500, 600`, `15px–16px` base, `1.6` line-height).
- **Numeric / SKUs / Prices (`font-mono`):** `JetBrains Mono` or `tabular-nums` for aligned pricing tables, MOQ counts, and `LD-2026-XXXX` / `ORD-` references.
- **Scale:**
  - Page `H1`: `text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight` (strictly 1 `H1` per page)
  - Section `H2`: `text-2xl sm:text-3xl font-bold`
  - Card Title `H3`: `text-base font-semibold`

---

## 3. Core Component & Layout Standards

### 3.1 Header & Mega-Menu
- Sticky top bar (`h-16` / `64px`) with subtle backdrop blur (`bg-white/95 backdrop-blur border-b border-slate-200`) + `2px` 4-color `UniqueStripe` at the very top edge.
- Left: CRM Logo (`unique-world-logo.jpg`, `h-9 w-auto`).
- Center: Clean 4-item primary nav (`Categories`, `Occasions`, `Industries`, `Catalogs`) + Search trigger (`Cmd+K` / input).
- Right: **`Get Quote (N)`** pill button (slides open Quote Basket drawer or navigates to `/quote-basket`).
- Mobile (`< 1024px`): Full-height slide-over drawer with touch-friendly `44px` minimum tap targets.

### 3.2 Editorial Product Card
- Aspect ratio `4:3` or `1:1` image container (`bg-slate-50 rounded-2xl overflow-hidden`) with smooth `scale-105` hover zoom (`duration-300`).
- Max **3** clean data points below image:
  1. Category micro-label (`text-[11px] uppercase tracking-wider text-slate-500`)
  2. Product Title (`line-clamp-2 font-semibold text-slate-900`)
  3. Starting Price + MOQ (`₹350 / pc • MOQ 50`) in crisp `tabular-nums`.
- Subtle hover/bottom action: **`Quick Enquire`** + **`View Details`**.

### 3.3 Product Detail Configurator (2-Column Sticky Layout)
- **Left Column (`lg:col-span-6`):** Main high-res image viewer + thumbnail strip + Spec Sheet PDF download pill.
- **Right Column (`lg:col-span-6`):**
  - Breadcrumb + Title (`H1`) + SKU badge.
  - Dynamic Specs Card (only renders `Fabric` if `show_fabric_spec`, `Variants` if present, `specs_json` key-value grid).
  - **Interactive Bulk Tier Calculator Card:** Visual slab pills (e.g., `50–99`, `100–249`, `250+`) + live quantity stepper showing real-time unit price & total savings.
  - **Branding & Print Position Card** (rendered when `is_customizable = true`): Radio cards for Embroidery / Screen Print / Laser / UV + conditional Print Position pills (`show_print_position = true`).
  - **Primary CTA Pair:** Full-width **`Add to Quote Basket`** (`#0284C7`) + **`Enquire Now`** (`#0F172A` outline) + **`Request 1 Sample`** toggle.

### 3.4 States, Motion & Accessibility (WCAG AA)
- **Skeletons:** Every async list/search/tracker uses clean pulse skeletons matching exact card dimensions (zero layout jump).
- **Empty States:** Helpful illustration/icon + `"Clear Filters"` or `"Browse All Categories"` CTA.
- **Error States:** Inline field validation + clear retry banner.
- **Motion:** Subtle `150ms–250ms` cubic-bezier transitions; respect `prefers-reduced-motion`.
- **Accessibility:** `4.5:1` minimum text contrast, visible `focus-visible:ring-2 focus-visible:ring-sky-600`, `aria-label` on icon buttons, keyboard-navigable modals & drawers.

---

## 4. Post-Audit Coherence & Anti-AI Rules (Added 2026-12-15)
- **Unified Soft-Square Radius System (`ui-review` §8):**
  - Buttons, inputs, chips, and badges: `rounded-lg` (`8px`).
  - Cards, image frames, and modals: `rounded-xl` (`12px`).
  - **Forbidden:** Mixing `rounded-full` pill buttons with `rounded-xl` cards or `rounded-md` badges.
- **Strict Sans Typography (No `font-mono` on Prose/Prices):**
  - Headings & prices use `Plus Jakarta Sans` (`tabular-nums` for numeric alignment); body, labels, eyebrows, and totals (`Estimated Total (Excl. GST)`) use `Inter`.
  - **Forbidden:** Using `font-mono` on prose labels, section eyebrows, or pricing callouts.
- **Logo Brand Color Restraint:**
  - Primary CTA: **Logo Red (`#DC2626`)** | Quote / WhatsApp / Savings CTA: **Logo Green (`#16A34A`)** | Active Links / Focus: **Sky (`#0284C7`)** | Highlights: **Amber (`#F59E0B`)**.
  - **Forbidden:** Large full-bleed dark `#0F172A` AI blocks or multi-color rainbow icon stickers (`IndustryGrid` must use monochrome slate icons).
- **Anti-Box-Stacking & Homepage Rhythm:**
  - Replace stacked white-card-inside-white-card grids on `/` and `/products/[slug]` with crisp horizontal `border-b border-slate-200` editorial dividers.
  - Budget slabs (`Under ₹50` to `Above ₹1,000`) MUST render in a clean **4×2 grid (`grid-cols-2 sm:grid-cols-4`)**, never a cramped 8-column row (`lg:grid-cols-8`).
  - Homepage must feature **Interactive Tabbed Product Discovery** (`All` | `Apparel` | `Drinkware` | `Bags & Kits`) and a **Client Trust Strip** immediately below the Hero.
- **Eager Brand Assets:** Footer logo `<Image>` uses `loading="eager"` so initial load audits report `0` undecoded images.

---

## 5. `docs/design/` Brand Asset & Token Redesign (Aligned Reference Spec)
Four full-page HTML reference prototypes exist in `docs/design/`:
1. `docs/design/unique_world_home_redesign/code.html` — Homepage (`/`)
2. `docs/design/unique_world_catalog_redesign/code.html` — Catalog & Filters (`/products`, `/categories/[slug]`)
3. `docs/design/unique_world_product_detail_redesign/code.html` — Product Detail (`/products/[slug]`)
4. `docs/design/unique_world_bulk_branding_redesign/code.html` — Bulk Ordering & In-House Branding (`/bulk-branding` / `/quote`)

### 5.1 Official Redesigned Brand Asset Color Tokens
| Token | Hex | Soft Surface | On-Soft Ink | Usage |
| :--- | :--- | :--- | :--- | :--- |
| `primary` / `ink` | `#121316` / `#181A1C` | `#F1F2F5` (`primary-soft`) | `#181A1C` | Primary headings, active dark tabs, borders |
| `ink-2` / `secondary` | `#66686D` / `#5D5E61` | `#F3F5F7` (`surface-2`) | `#181A1C` | Body copy, subtitles, secondary labels |
| `line` | `#E2E4E7` | — | — | Hairline dividers, card & input borders |
| `inverse` | `#1C1E20` | — | `#FFFFFF` | Dark footer & utility bar |
| `brand-red` | `#D32027` | `#FDECEC` | `#8F1419` | Primary conversion CTAs, urgency badges |
| `brand-blue` | `#0077B6` | `#E6F4FA` | `#004E78` | Links, branding accents, filter highlights |
| `brand-green` | `#159A49` | `#E8F7EE` | `#0D632E` | Quote / WhatsApp CTAs, GST/verified states |
| `brand-gold` | `#F5B800` | `#FFF8DB` | `#6E5200` | Star ratings, festive highlights |

### 5.2 Redesigned Typography Scale (`Figtree`)
- **Unified Font Family:** `Figtree` (`400, 500, 600, 700`) for `display`, `headline`, `title`, `body`, and `label`.
- **Scale:**
  - `display-lg`: `48px / 54px` (`-0.02em`, `700`) | mobile: `32px / 38px`
  - `headline-lg`: `32px / 38px` (`-0.015em`, `700`) | `headline-md`: `24px / 30px` (`600`)
  - `title-lg`: `20px / 26px` (`600`) | `title-md`: `16px / 22px` (`600`)
  - `body-lg`: `16px / 24px` (`400`) | `body-md`: `14px / 21px` (`400`)
  - `label-lg`: `14px / 20px` (`600`) | `label-md`: `12px / 16px` (`600`) | `label-sm`: `11px / 14px` (`500` — avoid below `12px` on primary prose/links)

### 5.3 Radius & Spacing Tokens
- **Radii:** `sm: 6px`, `DEFAULT: 10px`, `md: 12px`, `lg: 16px`, `xl: 24px`, `full: 9999px`
- **Spacing:** `section: 48px`, `section-lg: 64px`, `page-margin: 24px`
