# Phase 2: Full-Project RBAC Enforcement — Task Breakdown

> **Linked Plan:** [planning/RBAC_PHASE2_FULL_PROJECT_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/RBAC_PHASE2_FULL_PROJECT_PLAN.md)  
> **Status:** `Completed (All 29 Controllers, 21 Modules, Global Search, Dashboard & Frontend UI Gated & Verified)`  
> **Date:** 2026-12-05

---

## Mandatory Verification Protocol (After Every Batch)
1. `php artisan test` (100% pass rate, 0 failures).
2. `npm run build` (when frontend files change; 0 errors).
3. `php artisan system:verify` (after final batch; all routes `[OK 200]`, 0 Devanagari characters).

---

## Task List

### [RBAC2-001] Multi-Column Owner Scope Helpers (`PermissionService` & `Controller`)
- **Status:** `Pending`
- **Files:** `app/Services/PermissionService.php`, `app/Http/Controllers/Controller.php`
- **Scope:** Support `string|array $ownerColumns` in `canAccessOwner()` and `applyOwnerScope()` (e.g., `['created_by_id', 'assigned_to_id']` for Orders).
- **Acceptance Criteria:**
  - [ ] `applyOwnerScope($query, $user, 'orders', 'view', ['created_by_id', 'assigned_to_id'])` generates a grouped `WHERE (col1 IN (...) OR col2 IN (...))`.
  - [ ] `canAccessOwner($user, 'orders', 'update', [$order->created_by_id, $order->assigned_to_id])` returns `true` if any owner ID matches `own` or `team` scope.

### [RBAC2-002] Batch 1 — CRM & Sales (`LeadImport`, `Followup`, `Customer`, `Quotation`)
- **Status:** `Pending`
- **Files:**
  - Modify: `app/Http/Controllers/LeadImportController.php`
  - Modify: `app/Http/Controllers/FollowupController.php`
  - Modify: `app/Http/Controllers/CustomerController.php`
  - Modify: `app/Http/Controllers/QuotationController.php`
  - Create: `tests/Feature/CrmRbacEnforcementTest.php`
- **Acceptance Criteria:**
  - [ ] `LeadImportController` enforces `leads.create`.
  - [ ] `FollowupController` enforces `leads.view` / `leads.update` + `user_id`/lead owner scope.
  - [ ] `CustomerController` enforces `customers.view` / `create` / `update` + `account_owner_id` scope.
  - [ ] `QuotationController` enforces `quotations.view` / `create` / `update` / `export` + `created_by_id` scope; discount approval enforces `quotations.update` + manager/admin guard.
  - [ ] `CrmRbacEnforcementTest` passes and full `php artisan test` passes.

### [RBAC2-003] Batch 2 — Orders, Production, Dispatch & Payments
- **Status:** `Pending`
- **Files:**
  - Modify: `app/Http/Controllers/OrderController.php`
  - Modify: `app/Http/Controllers/OrderArtworkController.php`
  - Modify: `app/Http/Controllers/OrderProductionController.php`
  - Modify: `app/Http/Controllers/OrderDispatchController.php`
  - Modify: `app/Http/Controllers/OrderPaymentController.php`
  - Create: `tests/Feature/OrdersRbacEnforcementTest.php`
- **Acceptance Criteria:**
  - [ ] `OrderController` enforces `orders.view` / `create` / `update` + `['created_by_id', 'assigned_to_id']` scope.
  - [ ] `OrderArtworkController` & `OrderProductionController` enforce `production.create` / `update`.
  - [ ] `OrderDispatchController` enforces `dispatch.view` / `create` / `update` / `export`.
  - [ ] `OrderPaymentController` enforces `payments.create` / `delete`.
  - [ ] `OrdersRbacEnforcementTest` passes and full `php artisan test` passes.

### [RBAC2-004] Batch 3 — Messaging, Marketing & Catalog
- **Status:** `Pending`
- **Files:**
  - Modify: `app/Http/Controllers/EmailController.php`
  - Modify: `app/Http/Controllers/WhatsappController.php` (authenticated `send` only; webhooks stay public)
  - Modify: `app/Http/Controllers/MarketingCampaignController.php`
  - Modify: `app/Http/Controllers/DripSequenceController.php`
  - Modify: `app/Http/Controllers/ProductController.php`
  - Modify: `app/Http/Controllers/ProductCategoryController.php`
  - Modify: `app/Http/Controllers/CustomizationOptionController.php`
  - Create: `tests/Feature/MessagingCatalogRbacTest.php`
- **Acceptance Criteria:**
  - [ ] `EmailController` & `WhatsappController::send` enforce `email.create` / `whatsapp.create` + target record scope; WhatsApp webhooks remain publicly reachable.
  - [ ] `MarketingCampaignController` & `DripSequenceController` enforce `marketing` permissions.
  - [ ] `ProductController`, `ProductCategoryController`, `CustomizationOptionController` enforce `products` and `categories` permissions.
  - [ ] `MessagingCatalogRbacTest` passes and full `php artisan test` passes.

### [RBAC2-005] Batch 4 — Admin, Masters, Reports, Audits, Dashboard & Global Search
- **Status:** `Pending`
- **Files:**
  - Modify: `app/Http/Controllers/MasterDataController.php`
  - Modify: `app/Http/Controllers/ReportController.php`
  - Modify: `app/Http/Controllers/AuditLogController.php`
  - Modify: `app/Http/Controllers/Team/UserController.php`
  - Modify: `app/Http/Controllers/SettingController.php`
  - Modify: `app/Http/Controllers/DashboardController.php`
  - Modify: `app/Http/Controllers/GlobalSearchController.php`
  - Create: `tests/Feature/AdminHubsRbacTest.php`
- **Acceptance Criteria:**
  - [ ] `MasterDataController`, `ReportController`, `AuditLogController`, `UserController`, `SettingController` replace hardcoded `ensureRoles` with `PermissionService` (`masters`, `reports`, `audits`, `users`, `settings`).
  - [ ] `DashboardController` enforces `dashboard.view` and scopes KPIs by `own`/`team`/`company`.
  - [ ] `GlobalSearchController` filters search results per module's `view` permission & owner scope.
  - [ ] `AdminHubsRbacTest` passes and full `php artisan test` passes.

### [RBAC2-006] Batch 5 — Frontend Permission Composable, Sidebar & Action Gating
- **Status:** `Pending`
- **Files:**
  - Create: `resources/js/composables/usePermissions.js`
  - Modify: `resources/js/Layouts/AuthenticatedLayout.vue`
  - Modify: Core Vue pages (`Leads/*`, `Customers/*`, `Quotations/*`, `Orders/*`, `Products/*`, `Marketing/*`, `Reports/*`) to hide unauthorized Create/Edit/Delete/Export buttons.
- **Acceptance Criteria:**
  - [ ] `usePermissions()` provides `can(module, action)` and `scope(module, action)`.
  - [ ] Sidebar hides links for modules where `can(module, 'view')` is `false`.
  - [ ] Action buttons (`Create`, `Edit`, `Delete`, `Export`) respect `can(module, action)`.
  - [ ] `npm run build` passes with 0 errors and `php artisan system:verify` passes 100%.

### [RBAC2-007] Final End-to-End Verification & Documentation Update
- **Status:** `Pending`
- **Files:**
  - Update: `planning/RBAC_PHASE2_FULL_PROJECT_TASKS.md`, `planning/PROGRESS.md`
- **Acceptance Criteria:**
  - [ ] Full `php artisan test` passes 100%.
  - [ ] `php artisan system:verify` passes (0 pending migrations, all routes `[OK 200]`, 0 Devanagari characters).
  - [ ] `npm run build` passes with 0 errors.
