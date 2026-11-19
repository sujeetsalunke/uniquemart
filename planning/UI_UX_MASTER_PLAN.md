# UI/UX Master Plan & Design System Architecture

- **Project:** Unique Merchandise B2B Enterprise CRM
- **Author:** Antigravity UI/UX Architecture & Design System Squad
- **Status:** Approved for Implementation (Option A — Foundation & Component Library First)
- **Target Design Standard:** Modern B2B SaaS (Stripe / Linear / Tailwind UI tier)
- **Tech Stack:** Vue 3.5 (Composition API) + Inertia.js v3 + Tailwind CSS v4 + Lucide Icons (`lucide-vue-next`)

---

## 1. Executive Summary & Design Vision

The Unique Merchandise CRM is a specialized B2B corporate merchandising, quotation calculation, and lean production workflow system. 

### Core Design Philosophy
1. **High Information Density with Visual Breathability:** Corporate sales reps, telecallers, and managers handle high volumes of quotes, leads, and orders. Layouts must display critical numbers (GST, margins, quantities, SLA countdowns) without clutter or micro-straining.
2. **Deterministic Status & Semantic Palette:** No ambiguous states. Every state (Draft, Pending Approval, Won, Lost, Breached, In Production, Dispatched) has a dedicated, high-contrast, WCAG 2.1 AA-compliant color signature.
3. **Zero Emoji Icons in Core UI:** Replace all raw unicode emojis with crisp, lightweight, uniform Lucide SVG icons.
4. **Instant Keyboard Navigation & Speed:** `Cmd + K` search, ESC-to-close modals, auto-focused inputs, tab order alignment, and micro-transitions (150ms–200ms ease-out).

---

## 2. Comprehensive UI/UX Audit of Existing Codebase

| Component / Screen | Current State & Deficiencies | Required Architectural & Visual Changes |
|---|---|---|
| **Global Theme & CSS** (`resources/css/app.css`, `tailwind.config.js`) | Only basic `@import "tailwindcss";` and single brand emerald palette. No standardized semantic color tokens (`surface`, `border`, `text-primary`, `text-muted`, `accent`, `status-*`). | Define complete CSS custom property token system (`--color-surface`, `--color-border-subtle`, `--color-primary`, `--color-success`, etc.), Plus Jakarta Sans / Inter font scale, and Tailwind v4 theme mapping. |
| **AppShell Layout** (`AuthenticatedLayout.vue`) | Basic layout with simple flex container. Flash alerts use raw emoji icons (`✅`, `⚠️`). Inconsistent max-widths. | Premium SaaS layout container. Toast notifications / animated alert component (`UiAlert`) with progress timers, subtle ambient borders, and smooth slide-in transitions. |
| **Sidebar Navigation** (`AppSidebar.vue`) | Uses raw emojis (`📊`, `⏰`, `🎯`, `🏢`, `📁`, `👕`, `🎨`, `🧾`, `👥`, `🔑`, `⚙️`). Collapsed mode (`w-20`) cuts off text awkwardly without floating hover tooltips. | Replace all emojis with crisp Lucide SVG icons. Add floating tooltip popovers when collapsed. Subtle active pill indicator with emerald glow. Grouped navigation categories with clear typographic hierarchy. |
| **Top Header Bar** (`AppHeader.vue`) | Global search input is purely cosmetic with no keyboard listener. User dropdown is a static `div` with no interactive popover or logout menu. | Implement interactive `Cmd + K` search trigger, dynamic notification bell drawer, and user profile popover with Avatar, Role badge, Security settings link, and direct Logout action. |
| **Dashboard** (`Dashboard.vue`) | Completely static mock data ("0", "Ready for Phase 1"). | Modern executive command center with 4 dynamic KPI stat cards (with week-over-week trend indicators), live SLA urgency queue, recent quotation stream, and 1-click Quick Action shortcuts. |
| **Leads Pipeline** (`Leads/Index.vue`, `Leads/Show.vue`) | Kanban cards have basic borders and raw emojis (`📋`, `📄`, `+`, `🔍`). 360° timeline in `Show.vue` is a plain text list. | Kanban card elevation, deal value badge, SLA alert countdown pill, quick drag/action menu. 360° timeline transformed into vertical connected activity feed with event-specific colored icon nodes. |
| **Telecaller Work Desk** (`Followups/Index.vue`) | Tables lack density toggle and quick action buttons. Call outcome modal is rudimentary. | Modern calling desk with priority urgency tabs ("Overdue", "Today", "Upcoming"), 1-click call/WhatsApp trigger, and streamlined Outcome logger with smart next-followup datepicker. |
| **Quotations Engine** (`Quotations/Index.vue`, `Create.vue`, `Show.vue`) | Line items builder uses raw nested inputs with high cognitive load. Show page lacks visual approval stage stepper. | Interactive quotation studio with live sticky price breakdown (Subtotal, Line Discounts, CGST/SGST/IGST, Round-off, Grand Total), product variant quick selector, and dual approval visual banner. |
| **Customer Directory** (`Customers/Index.vue`) | Basic HTML table with no search/filter drawer or export action. | Data-dense table with company initials avatar, state code badges, direct quotation count, and primary contact card. |
| **Merchandise Catalog** (`Products/Index.vue`, `Create.vue`) | Grid view lacks image placeholders, variant counts, and category filter pills. | E-commerce style B2B catalog cards with variant pills, bulk discount tier visual tags, and MOQ badges. |
| **Authentication Screens** (`Login.vue`, `ForgotPassword.vue`) | Basic form inputs, missing loading spinner state, focus rings lack proper contrast. | Polished dark glassmorphic hero card, WCAG-compliant focus rings (`focus-visible:ring-2 focus-visible:ring-emerald-500`), and smooth button loading states. |

---

## 3. Design Tokens & Visual Specifications

### 3.1 Color Palette & Semantic Tokens
```css
:root {
  /* Surface & Background */
  --bg-app: #f8fafc;           /* Slate 50 */
  --bg-surface: #ffffff;       /* Pure White */
  --bg-surface-subtle: #f1f5f9;/* Slate 100 */
  --bg-surface-elevated: #ffffff;
  
  /* Borders */
  --border-subtle: #e2e8f0;    /* Slate 200 */
  --border-strong: #cbd5e1;    /* Slate 300 */
  --border-focus: #059669;     /* Emerald 600 */
  
  /* Brand Primary */
  --brand-50: #ecfdf5;
  --brand-100: #d1fae5;
  --brand-500: #10b981;
  --brand-600: #059669;        /* Primary Corporate Accent */
  --brand-700: #047857;
  
  /* Semantic Status Colors */
  --status-success-bg: #ecfdf5;
  --status-success-text: #065f46;
  --status-success-border: #a7f3d0;
  
  --status-warning-bg: #fffbeb;
  --status-warning-text: #92400e;
  --status-warning-border: #fde68a;
  
  --status-danger-bg: #fef2f2;
  --status-danger-text: #991b1b;
  --status-danger-border: #fecaca;
  
  --status-info-bg: #eff6ff;
  --status-info-text: #1e40af;
  --status-info-border: #bfdbfe;
}
```

### 3.2 Typography Scale
- **Headings Font:** `Plus Jakarta Sans`, sans-serif (SemiBold 600 / Bold 700)
- **Body & Data Font:** `Inter`, -apple-system, BlinkMacSystemFont, sans-serif (Regular 400 / Medium 500)
- **Monospace Codes & Currency:** `JetBrains Mono` / `ui-monospace` (for Quotation #, GSTIN, HSN, Tax amounts)

### 3.3 Radii & Elevation Shadows
- Buttons & Badges: `rounded-xl` (12px)
- Cards & Modals: `rounded-2xl` (16px) or `rounded-3xl` (24px) for hero containers
- Elevation:
  - Surface Card: `box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.05), 0 1px 2px -1px rgb(0 0 0 / 0.05);`
  - Dropdowns & Modals: `box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);`

---

## 4. Reusable Component Kit Architecture (`resources/js/Components/Ui/`)

1. **`UiButton.vue`**:
   - Props: `variant` (`primary`, `secondary`, `outline`, `ghost`, `danger`), `size` (`xs`, `sm`, `md`, `lg`), `loading` (boolean), `disabled` (boolean), `icon` (Lucide icon component).
2. **`UiBadge.vue`**:
   - Props: `variant` (`brand`, `success`, `warning`, `danger`, `info`, `neutral`), `size` (`sm`, `md`), `dot` (boolean pulse dot).
3. **`UiCard.vue`**:
   - Slots: `#header`, `#default`, `#footer`. Optional hover elevation effect.
4. **`UiModal.vue`**:
   - Accessible dialog with backdrop blur, keyboard ESC close, smooth scale-in transition, and header/footer slots.
5. **`UiInput.vue` & `UiSelect.vue`**:
   - Clean floating/subtle label, error message presentation, prefix/suffix Lucide icon slots, focus ring styling.
6. **`UiStatsCard.vue`**:
   - Value, Title, Trend percentage, Icon container with color accents.
7. **`UiAlert.vue`**:
   - Dismissible notification banner with matching status icon and message.
8. **`UiDropdown.vue`**:
   - Floating popover menu with click-outside listener for action bars and profile menus.

---

## 5. Phased Implementation Roadmap

- **Wave 1: Foundation & Primitives (Tasks UI-001 to UI-004)**
  - CSS tokens, typography, and core atomic UI components (`UiButton`, `UiBadge`, `UiCard`, `UiModal`, `UiInput`, `UiSelect`, `UiStatsCard`, `UiAlert`, `UiDropdown`).
- **Wave 2: AppShell & Layout Modernization (Tasks UI-005 to UI-006)**
  - Rebuilt `AppSidebar.vue` with Lucide icons, collapsed tooltips, and grouped navigation.
  - Rebuilt `AppHeader.vue` with global search, notifications indicator, and interactive User Menu.
  - Rebuilt `AuthenticatedLayout.vue` with animated flash alert toasts.
- **Wave 3: Sales Pipeline & Telecaller Desk Revamp (Tasks UI-007 to UI-009)**
  - Executive `Dashboard.vue` with live stat cards and recent activity.
  - `Leads/Index.vue` & `Leads/Show.vue` with polished Kanban, filters, and 360° timeline.
  - `Followups/Index.vue` Telecaller Desk with urgency tabs and call outcome workflow.
- **Wave 4: Merchandise Catalog & Quotations Studio Revamp (Tasks UI-010 to UI-012)**
  - `Quotations/Index.vue`, `Create.vue`, and `Show.vue` with modern interactive GST calculator, sticky summary, and approval stepper.
  - `Products/` and `CustomizationOptions/` e-commerce style catalog screens.
- **Wave 5: Admin, Settings & Verification (Tasks UI-013 to UI-015)**
  - `Settings/Company.vue`, `Team/Users/`, `Team/Roles/`, `Masters/`.
  - Comprehensive browser verification, responsive testing, and test suite green run.
