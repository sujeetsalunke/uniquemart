# UI/UX Micro-Level Task Breakdown

- **Status:** Ready for Wave 1 Execution
- **Design Standard:** WCAG 2.1 AA Compliant, Tailwind CSS v4, Lucide Icons, Vue 3.5

---

## Wave 1: Design Tokens, Typography & Reusable UI Primitives (Completed)

### [UI-001] Design Tokens & Typography Setup
- **Priority:** High
- **Status:** Completed
- **Files:** `resources/css/app.css`, `tailwind.config.js`, `resources/views/app.blade.php`
- **Actions:**
  - Import Google Fonts (`Plus Jakarta Sans` for headings, `Inter` for body, `JetBrains Mono` for codes/currency).
  - Define CSS custom properties for surfaces, borders, brand colors, and semantic statuses.
  - Extend Tailwind theme with tokens for shadows, radii, and status color utilities.
- **Acceptance Criteria:**
  - [x] Font families render correctly across headings, tables, and body.
  - [x] Color tokens accessible via CSS variables and Tailwind classes.
  - [x] Build completes cleanly with `npm run build`.

### [UI-002] Core Buttons, Badges & Alert Components
- **Priority:** High
- **Status:** Completed
- **Files Created:**
  - `resources/js/Components/Ui/UiButton.vue`
  - `resources/js/Components/Ui/UiBadge.vue`
  - `resources/js/Components/Ui/UiAlert.vue`
- **Actions:**
  - Built `UiButton` supporting variants (`primary`, `secondary`, `outline`, `ghost`, `danger`, `dark`), sizes (`xs`, `sm`, `md`, `lg`), loading spinner, and icon slots.
  - Built `UiBadge` supporting semantic states (`brand`, `success`, `warning`, `danger`, `info`, `purple`, `neutral`) with optional pulse dot.
  - Built `UiAlert` supporting dismissible banners with matching Lucide icons.
- **Acceptance Criteria:**
  - [x] All variants render with WCAG 2.1 AA contrast ratios (> 4.5:1).
  - [x] Button disables during async state and displays animated spinner.

### [UI-003] Card, StatCard & Modal Dialog Components
- **Priority:** High
- **Status:** Completed
- **Files Created:**
  - `resources/js/Components/Ui/UiCard.vue`
  - `resources/js/Components/Ui/UiStatsCard.vue`
  - `resources/js/Components/Ui/UiModal.vue`
- **Actions:**
  - Built `UiCard` with header, body, footer slots and subtle hover border effects.
  - Built `UiStatsCard` with title, metric value, trend indicator (positive/negative), and icon container.
  - Built `UiModal` with backdrop blur, smooth scale-in transition, keyboard ESC listener, and clean close button.
- **Acceptance Criteria:**
  - [x] Modal closes on ESC key press or backdrop click.
  - [x] Stat card renders trend badges with appropriate colors.

### [UI-004] Form Controls & Dropdown Popover
- **Priority:** High
- **Status:** Completed
- **Files Created:**
  - `resources/js/Components/Ui/UiInput.vue`
  - `resources/js/Components/Ui/UiSelect.vue`
  - `resources/js/Components/Ui/UiDropdown.vue`
- **Actions:**
  - Built form controls with integrated labels, helper text, error messages, and icon slots.
  - Built accessible `UiDropdown` with click-outside detection for action menus.
- **Acceptance Criteria:**
  - [x] Error messages display with red highlight and aria-invalid attributes.
  - [x] Dropdown closes when clicking outside the menu container.

---

## Wave 2: AppShell, Navigation & Layout Modernization (Completed)

### [UI-005] Modern Sidebar with Lucide Icons & Tooltips
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Components/AppSidebar.vue`
- **Actions:**
  - Replaced all unicode emojis with Lucide SVG icons (`LayoutDashboard`, `Headset`, `TrendingUp`, `Building2`, `FolderTree`, `Shirt`, `Palette`, `FileText`, `Users`, `ShieldCheck`, `Sliders`, `Settings`).
  - Added active pill styling with emerald glow indicator.
  - Implemented smooth collapse toggle with hover tooltips for collapsed mode (`w-20`).
  - Grouped navigation links into clear sections with uppercase micro-headers.
- **Acceptance Criteria:**
  - [x] Zero emojis remain in sidebar.
  - [x] Collapsed mode displays clean icon-only navigation with hover tooltips.
  - [x] Active route is prominently highlighted.

### [UI-006] Top Header Bar & Layout Toast Alerts
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Components/AppHeader.vue`, `resources/js/Layouts/AuthenticatedLayout.vue`
- **Actions:**
  - Added keyboard shortcut badge (`Cmd + K`) to global search bar.
  - Built interactive User Menu dropdown with avatar, role badge, profile settings link, and functional Logout button.
  - Enhanced notification bell with pulsating unread alert badge.
  - Upgraded flash messages in `AuthenticatedLayout.vue` to use modern `UiAlert` banners with slide-in animation.
- **Acceptance Criteria:**
  - [x] User menu dropdown allows 1-click logout and navigation to profile settings.
  - [x] Flash messages dismiss automatically or on close button click.

---

## Wave 3: Sales Pipeline & Telecaller Work Desk (Completed)

### [UI-007] Executive Dashboard Revamp
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Pages/Dashboard.vue`, `routes/web.php`
- **Actions:**
  - Connected dynamic KPI stat cards (Active Leads, SLA Breaches >2h, Pending Quotes, Converted Customers).
  - Added hero command banner with quick action shortcuts (New Lead, Build Quote).
  - Connected recent inbound leads list with deal value and SLA status.
  - Connected urgent telecaller call queue with 1-click follow-up actions.
- **Acceptance Criteria:**
  - [x] Dashboard displays accurate summary cards with Lucide icons.
  - [x] Quick action buttons open creation flows directly.

### [UI-008] Leads Pipeline Kanban & 360° Timeline Revamp
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Pages/Leads/Index.vue`, `resources/js/Pages/Leads/Show.vue`
- **Actions:**
  - Upgraded Kanban cards with deal value pill, SLA alert indicator, and quick 360° actions.
  - Upgraded List Table view with sorting, status badges, and cleaner density.
  - Redesigned 360° Lead Activity Timeline in `Show.vue` into a vertical node-connected feed with event-specific colored icons (lead created, follow-up, call note, quote sent, customer conversion).
  - Converted all modals to use accessible `UiModal` with clean form validation.
- **Acceptance Criteria:**
  - [x] Kanban and Table toggles work seamlessly with zero layout shifting.
  - [x] Timeline clearly visualizes the entire history of the lead.

### [UI-009] Telecaller Desk Modernization
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Pages/Followups/Index.vue`
- **Actions:**
  - Reorganized into urgency tabs ("Overdue / SLA Breach", "Due Today", "Upcoming", "Completed").
  - Added direct "Click to Call" (`tel:`) and "WhatsApp Nudge" action buttons.
  - Upgraded Outcome Completion Modal with structured outcome radio cards and auto next-followup scheduler directly on desk.
- **Acceptance Criteria:**
  - [x] Overdue items prominently flagged with animated ping badges.
  - [x] Outcome modal saves seamlessly with zero validation errors.

---

## Wave 4: Merchandise Catalog & Quotation Studio (Completed)

### [UI-010] Interactive Quotation Studio & GST Calculator
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Pages/Quotations/Create.vue`
- **Actions:**
  - Redesigned client selection step with clean lead/customer card picker with auto-state code detection.
  - Redesigned line item row editor into a structured, responsive table with variant selection and customization options.
  - Added live sticky Summary Card showing real-time Subtotal, Customization Setup Fees, Discount, CGST/SGST/IGST breakdown, and Total.
- **Acceptance Criteria:**
  - [x] Live price math updates in real time as quantities and discounts are edited.
  - [x] High discount (> 10%) displays immediate approval notice.
  - [x] Verified in Chrome with Option 1 light theme.

### [UI-011] Quotation 360° View & Public Proposal Portal
- **Priority:** High
- **Status:** Completed
- **Files Modified:** `resources/js/Pages/Quotations/Show.vue`, `resources/js/Pages/Quotations/Index.vue`
- **Actions:**
  - Added visual Stage Stepper (`Draft -> Sent -> Viewed -> Accepted -> In Production`).
  - Added prominent internal discount approval banner for managers.
  - One-click copy for public client link with visual "Copied!" tooltip.
  - Upgraded Quotations Index with search, regime badges, and 360° actions.
- **Acceptance Criteria:**
  - [x] Public portal link copy works smoothly with visual feedback.
  - [x] Internal approval actions work smoothly with instant status reflection.
  - [x] Verified in Chrome with Option 1 light theme.

### [UI-012] Merchandise Products Catalog & Customizations
- **Priority:** Medium
- **Status:** Completed
- **Files Modified:** `resources/js/Pages/Products/Index.vue`, `resources/js/Pages/Products/Create.vue`
- **Actions:**
  - Redesigned product catalog cards with category badges, variant pills, and bulk tier volume tags.
  - Streamlined product creation with dynamic multi-row variant builder and live profit margin calculation.
- **Acceptance Criteria:**
  - [x] Products grid displays clear commercial details (SKU, MOQ, Base Cost, Selling Price, GST).
  - [x] Verified in Chrome with Option 1 light theme.

---

## Wave 5: Admin, Settings & Verification

### [UI-013] System Settings & User Management Revamp
- **Priority:** Medium
- **Files to Modify:** `resources/js/Pages/Settings/Company.vue`, `Team/Users/Index.vue`, `Team/Roles/Index.vue`, `Masters/Index.vue`
- **Actions:**
  - Modernize Company Settings form with tabbed sections (Profile, Tax, Telecaller Workspace, Security).
  - Enhance User Directory with role badges, status switches, and new user invitation modal.
- **Acceptance Criteria:**
  - [ ] Settings save cleanly with instant success feedback.

### [UI-014] Full Test Suite & Lint Verification
- **Priority:** High
- **Actions:**
  - Run `php artisan test` (verify 22 tests pass with 0 failures).
  - Run `./vendor/bin/pint --test` (verify 0 style violations).
  - Run `npm run build` (verify clean asset generation with zero bundle errors).
- **Acceptance Criteria:**
  - [ ] 100% green test pass rate, 0 lint errors, clean production build.
