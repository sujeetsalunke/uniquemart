# System Audit Fix Plan (Modules 1–9)

## 1. Objective
Resolve every verified functional bug, schema/validation mismatch, security/tenancy gap, and UX usability blocker identified in the 7-option System Audit without adding unrequested features.

## 2. Execution Strategy (5 Bounded Batches)
1. **Batch 1 — Global Shell, Auth, Dashboard & Security:** Fix `Security.vue` `PUT`→`POST` 405 bug, `InputSanitizationMiddleware` password corruption, `HandleInertiaRequests` shared company + status/error flashes, `Dashboard.vue` timestamp formatting, and `throttle:login` + active-user check.
2. **Batch 2 — Team, Roles & Company Settings:** Enforce admin role checks in `UserController`, `RoleController`, `SettingController`; align `SettingController` validation lengths with DB columns; fix `Users/Index.vue`, `Roles/Index.vue`, and `Settings/Company.vue` error rendering and hidden-tab `required` trap.
3. **Batch 3 — Masters & Setup:** Fix shadowed legacy routes in `routes/web.php`; fix `MasterDataController` `sizes.category_type`, `NOT NULL` defaults, JSON `available_variables`, and referential checks; fix all modal field mismatches in `Masters/Index.vue` and route `categories`/`customization_options` to their dedicated pages.
4. **Batch 4 — Products, Leads, Import & Follow-ups:** Guard `ProductCategoryController::destroy` against soft-deleted products and circular parents; validate `variant_sku` uniqueness; scope `StoreLeadRequest`/`UpdateLeadRequest` by `company_id` and clamp `product_category_inquiry`; fix `Leads/Show.vue` `f.is_completed` & `lostReasons`; fix `Followups/Index.vue` date-based tabs and soft-deleted lead crash.
5. **Batch 5 — Customers, Quotations & Orders:** Fix `CustomerController::merge` self-merge & `Order` re-linking + add Create/Merge UI in `Customers/Index.vue`; fix `Quotations/Show.vue` `gst_number`, `Create.vue` errors/dynamic GST, `PublicQuotationController` expiry/status guards, and `pdf.blade.php` `DejaVu Sans` `₹` font; fix `Orders/Create.vue` quotation-mode blank item bug, `Orders/Show.vue` `pay.payment_mode?.name`, `Orders/Dispatch.vue` `?tab=dispatch`, and `OrderService` cancelled-order guards.

## 3. Verification Gate (All 7 Options)
- Regression PHPUnit tests covering all fixed bugs + full `php artisan test`
- `php artisan system:verify` on MySQL `unique_crm`
- `npm run build`
- Live Google Chrome E2E across all 21+ routes + interactive flows + PDF/CSV downloads
