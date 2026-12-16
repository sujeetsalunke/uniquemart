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
