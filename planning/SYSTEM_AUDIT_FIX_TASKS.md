# System Audit Micro-Level Task Checklist

## Batch 1 — Global Shell, Auth, Dashboard & Security
- [x] **TASK-FIX-01**: Update `app/Http/Middleware/HandleInertiaRequests.php` to include `company:id,name,state_code` on `auth.user` and `flash.status`; update `resources/js/Layouts/AuthenticatedLayout.vue` to display `flash.status` and general `errors.error` alerts.
- [x] **TASK-FIX-02**: Fix `resources/js/Pages/Profile/Security.vue` (`passwordForm.post('/profile/password')`, display `passwordForm.errors.*`, replace fake `Revoke Other Sessions` stub with honest active session info).
- [x] **TASK-FIX-03**: Update `resources/js/Pages/Dashboard.vue` to format `scheduled_at` cleanly and use shared `auth.user.company.name`.
- [x] **TASK-FIX-04**: Exclude `password`, `password_confirmation`, `current_password` from `strip_tags()` in `app/Http/Middleware/InputSanitizationMiddleware.php`; apply `throttle:login` on `POST /login` and active-status check on authenticated routes.

## Batch 2 — Team, Roles & Company Settings
- [x] **TASK-FIX-05**: Enforce `super_admin`/`admin` authorization in `UserController`, `RoleController`, and `SettingController` (block non-admins with 403 and prevent privilege escalation).
- [x] **TASK-FIX-06**: Fix `resources/js/Pages/Team/Users/Index.vue` (`role.display_name`, render `createForm.errors.*` / `editForm.errors.*`, `clearErrors()`, loading states, empty state) and `resources/js/Pages/Team/Roles/Index.vue` (remove non-existent `slug`/`is_system` bindings, show `display_name`).
- [x] **TASK-FIX-07**: Align `app/Http/Controllers/SettingController.php` `max` validation lengths with `companies` DB columns (`state_code:2`, `city:100`, `bank_name:128`, `bank_branch:128`, `upi_id:64`, `msme_registration_no:32`); fix `resources/js/Pages/Settings/Company.vue` error rendering and hidden-tab `required` trap.

## Batch 3 — Masters & Setup
- [x] **TASK-FIX-08**: Reorder legacy `/masters/lost-reasons`, `/masters/payment-modes`, `/masters/dispatch-methods`, `/masters/document-types` before `/masters/{type}` in `routes/web.php`.
- [x] **TASK-FIX-09**: Fix `app/Http/Controllers/MasterDataController.php`: add `capacity`/`dimension` to `sizes.category_type`, coalesce `NOT NULL` boolean/sort fields, validate `available_variables`, expand `hasReferentialConflict()`.
- [x] **TASK-FIX-10**: Fix `resources/js/Pages/Masters/Index.vue`: align modal field bindings (`whatsapp_templates`, `terms_presets`, `bank_accounts`, `uoms`, `production_stages`, `warehouses`, `tax_slabs`, `statuses`, `packaging_types`, `vendors`), render `modalForm.errors.*`, add loading states, and link `categories`/`customization_options` to their dedicated routes.

## Batch 4 — Products, Leads, Import & Follow-ups
- [x] **TASK-FIX-11**: Guard `ProductCategoryController::destroy` against soft-deleted products and multi-hop circular parents; validate `variants.*.variant_sku` uniqueness & `size` `max:32` in `StoreProductRequest`/`UpdateProductRequest`; display `errors.*` in `Categories/Index.vue`, `CustomizationOptions/Index.vue`, `Products/Create.vue`, `Products/Edit.vue`.
- [x] **TASK-FIX-12**: Scope `source_id`, `status_id`, `items.*.category_id` by `company_id` in `StoreLeadRequest`/`UpdateLeadRequest`; clamp `product_category_inquiry` to 128 chars; wrap `LeadItem` sync in `DB::transaction`; route `status_id` update through `LeadService::updateStatus()`.
- [x] **TASK-FIX-13**: Fix `LeadImportService` in-file duplicate handling under `update` mode and safe UTF-8 handling.
- [x] **TASK-FIX-14**: Fix `resources/js/Pages/Leads/Show.vue` follow-up completed status (`f.outcome !== 'pending' || Boolean(f.completed_at)`), wire `lostReasons` modal on Lost stage, and add loading/error feedback to modals.
- [x] **TASK-FIX-15**: Fix `resources/js/Pages/Followups/Index.vue` date-based `Overdue` / `Today` / `Upcoming` filtering & timestamp formatting; guard `LeadService::completeFollowup()` against soft-deleted leads.

## Batch 5 — Customers, Quotations & Orders
- [x] **TASK-FIX-16**: Fix `CustomerController::merge` self-merge check + `company_id` validation, `CustomerService::mergeCustomers` `Order` re-linking, `state_code` `max:2`, and add search + Create/Merge modals in `resources/js/Pages/Customers/Index.vue`.
- [x] **TASK-FIX-17**: Fix `QuotationController` line-item `company_id` scoping & bounds, `QuotationService::rejectDiscount` (`discount_rejection_reason` fillable) & `max(version_number)+1`, and `PublicQuotationController` expiry/status/reason-length guards.
- [x] **TASK-FIX-18**: Fix `Quotations/Show.vue` (`lead?.gst_number`), `Quotations/Index.vue` (company search), `Quotations/Create.vue` (errors + company `state_code` + dynamic GST), and `quotations/pdf.blade.php` (`DejaVu Sans` for `₹`).
- [x] **TASK-FIX-19**: Fix `Orders/Create.vue` (skip empty `items` in `quotation` mode, render errors), `Orders/Show.vue` (`pay.payment_mode?.name`, errors, loading states, `?tab=` support), and `Orders/Dispatch.vue` (`?tab=dispatch` link).
- [x] **TASK-FIX-20**: Add cancelled/delivered state & overpayment guards in `OrderService` / `StoreOrderPaymentRequest`, and clamp artwork filename length in `OrderArtworkController`.

## Batch 6 — Full Re-Verification (Options 1–7)
- [x] **TASK-FIX-21**: Add regression tests, run `php artisan test`, `php artisan system:verify`, `npm run build`, and Live Google Chrome E2E across all 21+ routes + interactive flows.
