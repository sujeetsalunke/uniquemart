# Remaining UI Polish — Task Checklist (Pre-Phase 6)

### TASK-UIP-01: Customers Directory (`Customers/Index.vue`)
- [x] Add live Search input (filter by `customer_code`, `company_name`, `contact_person`, `phone`, `gstin`).
- [x] Add **Add Customer** button + modal wired to `POST /customers` with `createForm.errors` banner and loading state.
- [x] Add **Merge Duplicate** action + modal wired to `POST /customers/{customer}/merge` with `mergeForm.errors` banner and loading state.

### TASK-UIP-02: Products & Categories (`Categories`, `CustomizationOptions`, `Products`)
- [x] Render `form.errors` banner in `Categories/Index.vue` and `CustomizationOptions/Index.vue` modals + loading/disabled state on delete buttons.
- [x] Render `form.errors` banner in `Products/Create.vue` and `Products/Edit.vue`.
- [x] Fix `Products/Edit.vue` `hasVariants` / `hasBulkPricing` toggles to auto-add a starter row when checked, and add `disabled:opacity-50` on submit button.
- [x] Update `Products/Index.vue` `Quote` button to link `/quotations/create?product_id=${product.id}` and pre-select that product in `Quotations/Create.vue`.

### TASK-UIP-03: Leads Modals & Lost Reason Prompt (`Leads/Index.vue`, `Leads/Show.vue`)
- [x] Render `form.errors` banner in `Leads/Index.vue` Create Lead modal and fix client validation/loading state.
- [x] Render `editForm.errors` banner in `Leads/Show.vue` Edit modal, add loading/error feedback to Note/Followup/Merge modals, and show empty state when `otherLeads` is empty.
- [x] Prompt for `lost_reason_id` (using `lostReasons`) when changing a lead's stage to a Lost stage in `Leads/Show.vue`.

### TASK-UIP-04: Quotations & Public Portal (`Quotations/Create.vue`, `Show.vue`, `public.blade.php`)
- [x] Render `form.errors` banner in `Quotations/Create.vue`, use `auth.user.company.state_code || '27'`, and replace hardcoded `18%` / `9%+9%` labels with dynamic GST wording.
- [x] In `Quotations/Show.vue`: format `valid_until`, display `terms_and_conditions_snapshot`, add loading/disabled state on action buttons, and prompt for `reason` on `Reject Concession`.
- [x] In `resources/views/quotations/public.blade.php`: render `@if($errors->any())` alert banner.

### TASK-UIP-05: Orders Forms & Action States (`Orders/Create.vue`, `Orders/Show.vue`)
- [x] Render `form.errors` banner in `Orders/Create.vue`, clear `customer_id` on `switchMode('quotation')`, and show live subtotal/GST/total preview in `direct` mode.
- [x] Render `*.errors` banners in `Orders/Show.vue` (Artwork, Stage, Dispatch, Payment forms), add loading/disabled states on `transitionTo`, `approveProof`, `updateStage`, `markDelivered`, `voidPayment`, and reset `paymentForm.amount` to updated `balance_amount` after payment.

### TASK-UIP-06: Verification & Phase 6 Readiness
- [x] Run `php artisan test`, `php artisan system:verify`, `npm run build`, and Live Chrome E2E verification.
- [x] Update `planning/PROGRESS.md` and proceed to Phase 6 (Analytics & Go-Live).
