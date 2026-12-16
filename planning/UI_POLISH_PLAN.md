# Remaining UI Polish — Implementation Plan (Pre-Phase 6)

## 1. Objective
Complete all remaining small UI/UX polish items across Customers, Products, Leads, Quotations, and Orders so every existing screen is 100% consistent, shows inline validation errors, prevents accidental dummy submissions, and provides clean loading/empty states before starting Phase 6 (Analytics & Go-Live).

## 2. Scope (5 Bounded Modules)
1. **Customers Directory (`Customers/Index.vue`):** Add Search bar, **Add Customer** modal (`POST /customers`), and **Merge Duplicate** modal (`POST /customers/{customer}/merge`) with inline error banners.
2. **Products & Categories (`Categories/Index.vue`, `CustomizationOptions/Index.vue`, `Products/Create.vue`, `Products/Edit.vue`, `Products/Index.vue`):** Surface `form.errors.*` across all forms/modals, fix `Products/Edit.vue` variant/bulk-pricing toggle auto-row, and pass `?product_id=...` from `Products/Index.vue` to `Quotations/Create.vue`.
3. **Leads (`Leads/Index.vue`, `Leads/Show.vue`):** Surface validation error banners and loading states in Create/Edit/Note/Followup/Merge modals, add `lostReasons` prompt when moving to a Lost stage, and add empty state for `otherLeads`.
4. **Quotations (`Quotations/Create.vue`, `Quotations/Show.vue`, `public.blade.php`):** Surface `form.errors.*`, use tenant `auth.user.company.state_code` instead of hardcoded `'27'`, show dynamic GST labels, format `valid_until`, display `terms_and_conditions_snapshot`, and render `@if($errors->any())` in `public.blade.php`.
5. **Orders (`Orders/Create.vue`, `Orders/Show.vue`):** Surface `form.errors.*` banners on `Orders/Create.vue` and all 4 forms in `Orders/Show.vue`, add loading/disabled states on status/artwork/stage/delivery/void actions, and sync `paymentForm.amount` with updated `order.balance_amount`.

## 3. Verification Gate
- `php artisan test` (100% pass rate)
- `php artisan system:verify` (MySQL `unique_crm`, 21+ routes `200 OK`, 0 Devanagari)
- `npm run build` (clean Vite build)
- Live Google Chrome E2E verification on updated screens (0 console/page/HTTP errors)
