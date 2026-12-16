# Phase 2: Full-Project RBAC Enforcement Plan (All Modules, Flows & UI)

> **Prerequisite Completed:** Phase 1 ([ROLES_MATRIX_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/ROLES_MATRIX_PLAN.md)) + `LeadController` Pilot ([LeadRbacEnforcementTest.php](file:///Users/sujeetsalunke/Sites/unique/tests/Feature/LeadRbacEnforcementTest.php))  
> **Status:** `PROPOSED — Complete Project Blueprint`  
> **Date:** 2026-12-05

---

## 1. Goal & Scope
Connect **every authenticated controller, query, export, search endpoint, and UI navigation/action** in the ERP to `PermissionService` and `config/permissions.php` so that edits made in `/team/roles` immediately control:
1. **Action Authorization (`view`, `create`, `update`, `delete`, `export`)** across all 21 modules.
2. **Data Visibility Scoping (`none`, `own`, `team`, `company`)** across all user-owned records.
3. **Frontend Navigation & Action Visibility** via `auth.permissions` shared in `HandleInertiaRequests`.

---

## 2. Complete 29-Controller Inventory & Mapping

Every controller in `app/Http/Controllers/` is accounted for below — zero missed files or flows:

### Group A — Completed / System-Exempt
| Controller | Module | Status / Rule |
| :--- | :--- | :--- |
| `Controller` | Base | Has `ensurePermission()` & `ensureRecordScope()`. |
| `Team\RoleController` | `roles` | **Done (Phase 1)** — `super_admin`/`admin` + self-lockout guard. |
| `LeadController` | `leads` | **Done (Phase 2 Pilot)** — `view`, `create`, `update`, `delete`, `export` + `owner_id` scope. |
| `ProfileController` | — | Self-service password/security (all authenticated users). |
| `NotificationController` | — | Own notifications only (`user_id === Auth::id()`). |
| `PublicQuotationController` | — | Public `/q/{token}` customer portal (no auth). |

### Group B — CRM & Sales Flows (To Enforce)
| Controller | Module | Actions | Ownership Column / Scoping |
| :--- | :--- | :--- | :--- |
| `LeadImportController` | `leads` | `create` (`template`, `preview`, `store`) | Company-scoped import; assigned `owner_id` defaults to importer when `own`. |
| `FollowupController` | `leads` | `index` (`view`), `complete` (`update`) | `user_id` OR linked `lead.owner_id` (`own` / `team` / `company`). |
| `CustomerController` | `customers` | `index`/`show` (`view`), `store` (`create`), `merge`/`storeDocument`/`destroyDocument` (`update`) | `account_owner_id` (`own` / `team` / `company`). |
| `QuotationController` | `quotations` | `index`/`show` (`view`), `create`/`store`/`revision` (`create`/`update`), `downloadPdf`/`streamPdf` (`export`) | `created_by_id` (`own` / `team` / `company`). `approveDiscount`/`rejectDiscount` requires `quotations.update` + manager/admin role (`team`/`company`). |

### Group C — Orders, Production, Dispatch & Payments (To Enforce)
| Controller | Module | Actions | Ownership Column / Scoping |
| :--- | :--- | :--- | :--- |
| `OrderController` | `orders` | `index`/`show` (`view`), `create`/`store` (`create`), `update`/`updateStatus` (`update`) | `created_by_id` OR `assigned_to_id` (multi-column scope helper in `PermissionService`). |
| `OrderArtworkController` | `production` | `store` (`create`), `approve` (`update`) | `production` module permission + `order.company_id` check. |
| `OrderProductionController` | `production` | `store` (`create`), `update` (`update`) | `production` module permission + `order.company_id` check. |
| `OrderDispatchController` | `dispatch` | `queue` (`view`), `store` (`create`), `markDelivered` (`update`), `downloadChallanPdf` (`export`) | `dispatch` module permission + `order.company_id` check. |
| `OrderPaymentController` | `payments` | `store` (`create`), `destroy` (`delete`) | `payments` module permission + `order.company_id` check. |

### Group D — Messaging, Marketing, Catalog & Admin (To Enforce)
| Controller | Module | Actions | Notes |
| :--- | :--- | :--- | :--- |
| `EmailController` | `email` | `send` (`create`) | Plus `ensureRecordScope` on target Lead (`leads.update`) or Customer (`customers.update`). |
| `WhatsappController` | `whatsapp` | `send` (`create`) | Plus target Lead/Customer scope. **Keep `verifyWebhook` & `handleWebhook` public!** |
| `MarketingCampaignController` | `marketing` | `index`/`show` (`view`), `previewAudience`/`storeSegment`/`store`/`launch` (`create`) | Replaces hardcoded `ensureRoles(['super_admin','admin','sales_manager'])`. |
| `DripSequenceController` | `marketing` | `index` (`view`), `store` (`create`), `toggleActive`/`enrollLead`/`stopEnrollment` (`update`) | Replaces hardcoded `ensureRoles(...)`. |
| `ProductController` | `products` | `index` (`view`), `create`/`store`/`clone` (`create`), `edit`/`update`/`toggleStatus` (`update`), `catalogPdf` (`export`) | Company-scoped catalog. |
| `ProductCategoryController` | `categories` | `index` (`view`), `store` (`create`), `update` (`update`), `destroy` (`delete`) | Company-scoped categories. |
| `CustomizationOptionController` | `products` | `index` (`view`), `store` (`create`), `update` (`update`), `destroy` (`delete`) | Company-scoped branding options. |
| `MasterDataController` | `masters` | `index` (`view`), `store*` (`create`), `update*` (`update`), `delete*/destroy*` (`delete`) | Replaces hardcoded `ensureRoles(...)`. |
| `ReportController` | `reports` | `index`/`show` (`view`), `export` (`export`) | Replaces hardcoded `ALLOWED_ROLES`; passes `scope` to `ReportService` when `own`/`team`. |
| `AuditLogController` | `audits` | `index` (`view`), `export` (`export`) | Replaces hardcoded `ensureRoles(['super_admin','admin'])`. |
| `Team\UserController` | `users` | `index` (`view`), `store` (`create`), `update`/`toggleStatus`/`resetPassword`/`updateTargets` (`update`) | Replaces hardcoded `ensureRoles(...)`; retains `team` scope support for `updateTargets`. |
| `SettingController` | `settings` | `index` (`view`), `update`/`testEmail` (`update`) | Replaces hardcoded `ensureRoles(['super_admin','admin'])`. |

### Group E — Cross-Cutting Hubs & Frontend UI (To Enforce)
| Area | Details |
| :--- | :--- |
| `DashboardController` | Check `dashboard.view`; scope Leads/Quotations/Orders/Follow-ups KPIs & widgets by `PermissionService` (`own` / `team` / `company`) and only include modules the user can `view`. |
| `GlobalSearchController` | Filter each search category (`leads`, `customers`, `quotations`, `orders`, `products`) using `hasPermission(module, 'view')` and `applyOwnerScope(...)` so users never see unauthorized records in search results. |
| Frontend Composable (`resources/js/composables/usePermissions.js`) | Expose `can(module, action = 'view')` and `scope(module, action = 'view')` reading `usePage().props.auth.permissions`. |
| Navigation & Page Action Gating (`AuthenticatedLayout.vue` + Vue Pages) | Hide sidebar links when `!can(module, 'view')`; hide Create/Edit/Delete/Export buttons when `!can(module, action)`. |

---

## 3. Technical Prerequisites Before Batch Execution
1. **Multi-Column Owner Scoping (`Order` & `Followup`):**
   - Extend `PermissionService::canAccessOwner()` and `applyOwnerScope()` to accept `string|array $ownerColumns` (e.g., `['created_by_id', 'assigned_to_id']` for `Order`, and `user_id` or `lead.owner_id` for `LeadFollowup`) so an executive sees orders they created **or** were assigned to.
2. **Test Compatibility:**
   - Because `PermissionService::getScope()` falls back to `config/permissions.php` when a role has 0 rows in `permissions`, existing tests that don't seed `RolePermissionSeeder` continue passing while seeded tests & live MySQL enforce exact DB matrix rules.
3. **Config Alignment Check:**
   - Verify `config/permissions.php` defaults match existing `EnsureRoles` expectations (e.g., `sales_manager` has `marketing.create = team`, `masters.view = company`, `reports.view = company`, `users.view = team`; let's ensure `sales_manager` also has `masters.create`/`update` if needed, or update tests accordingly).

---

## 4. Risks & Rollback Strategy
- **Risk 1: Existing tests fail when `ensureRoles` is replaced by `PermissionService`.**
  - *Mitigation:* Run `php artisan test` after **every single batch** (CRM, Orders, Messaging/Catalog, Admin/Hubs, Frontend) rather than waiting until the end.
- **Risk 2: `Order` assigned to a designer/production user vs created by a sales rep.**
  - *Mitigation:* Multi-column scope `['created_by_id', 'assigned_to_id']` + `production` / `dispatch` modules having `orders.view = company` in `config/permissions.php`.
- **Rollback Strategy:**
  - Each batch touches a bounded set of controllers + 1 dedicated Feature test file, making `git revert` per batch clean and risk-free.
