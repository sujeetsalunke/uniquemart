# Roles & Permissions Matrix — Task Breakdown

> **Linked Plan:** [planning/ROLES_MATRIX_PLAN.md](file:///Users/sujeetsalunke/Sites/unique/planning/ROLES_MATRIX_PLAN.md)  
> **Status:** `Implemented (Backend, Seeder, UI, PHPUnit, Build & System Verify Passed; Interactive Chrome E2E blocked by disabled chrome_devtools MCP tools)`  
> **Date:** 2026-12-05

---

## Mandatory 5-Step Verification & Testing Protocol
Every task batch MUST pass before marking complete:
1. **Real MySQL Database:** Verify migrations (`php artisan migrate:status`) and idempotent seeding on `unique_crm`.
2. **Automated Tests:** Run `php artisan test` (100% pass rate, 0 failures).
3. **System Verification:** Run `php artisan system:verify`.
4. **Frontend Production Build:** Run `npm run build` (0 syntax/Vite errors).
5. **Live Chrome E2E + Language Audit:** Verify interactive UI in Chrome (0 console/page errors) and 0 Devanagari characters in `app/`, `resources/`, `routes/`.

---

## Task List

### [RBAC-001] Define Central Permission Catalog & Default Matrix
- **Status:** `Backlog`
- **Priority:** `High`
- **Files to create/modify:**
  - Create: `config/permissions.php` (defines 21 grouped modules, 5 actions `view|create|update|delete|export`, 4 scopes `none|own|team|company`, and baseline defaults for all 12 roles)
- **Acceptance Criteria:**
  - [ ] All 21 modules from `SuperAdminUserSeeder` are grouped cleanly into 4 business domains (*CRM & Sales*, *Operations*, *Engagement & Growth*, *Catalog & Admin*).
  - [ ] All 12 roles from `RoleSeeder` have explicit, realistic default scopes per module/action.
  - [ ] `super_admin` defaults to `company` across all 21 × 5 = 105 rules.

### [RBAC-002] Create Idempotent `RolePermissionSeeder` & Run on MySQL
- **Status:** `Backlog`
- **Priority:** `High`
- **Files to create/modify:**
  - Create: `database/seeders/RolePermissionSeeder.php`
  - Modify: `database/seeders/DatabaseSeeder.php`, `database/seeders/SuperAdminUserSeeder.php` (reuse `config('permissions')` instead of duplicating the 21-module array)
- **Acceptance Criteria:**
  - [ ] Running `RolePermissionSeeder` seeds permissions for all 12 roles using `Permission::updateOrCreate`.
  - [ ] Re-running the seeder is idempotent (no duplicate rows, no errors).
  - [ ] Standard roles (`sales_manager`, `telecaller`, `accountant`, etc.) no longer show `0 Rules Active`.

### [RBAC-003] Enhance `PermissionService` & Inertia Shared Auth Context
- **Status:** `Backlog`
- **Priority:** `Medium`
- **Files to modify:**
  - Modify: `app/Services/PermissionService.php` (add `hasPermission()`, `getPermissionsMap()`, `getRoleMatrix()`, and `updateRolePermissions()` / `resetRoleDefaults()` helpers)
  - Modify: `app/Http/Middleware/HandleInertiaRequests.php` (share compact `auth.permissions` map for active role)
- **Acceptance Criteria:**
  - [ ] `PermissionService::hasPermission($user, $module, $action)` returns `true` when scope is not `'none'`, and `false` when `'none'` or missing.
  - [ ] `super_admin` always resolves to `'company'` scope safely.
  - [ ] No existing controller or test behavior is broken.

### [RBAC-004] Add Role Matrix Update & Reset Endpoints with Lockout Guards
- **Status:** `Backlog`
- **Priority:** `High`
- **Files to create/modify:**
  - Create: `app/Http/Requests/UpdateRolePermissionsRequest.php`
  - Modify: `app/Http/Controllers/Team/RoleController.php` (`index`, `updatePermissions`, `resetDefaults`)
  - Modify: `routes/web.php` (`PUT /team/roles/{role}/permissions`, `POST /team/roles/{role}/reset-defaults`)
- **Acceptance Criteria:**
  - [ ] Only `super_admin` and `admin` can view or update role permissions (others receive HTTP 403).
  - [ ] Modifying `super_admin` permissions is blocked (HTTP 403/422) to prevent owner lockout.
  - [ ] `admin` cannot set `roles.view` or `roles.update` to `none` on the `admin` role.
  - [ ] Updates run inside `DB::transaction()` and log an entry in `audit_logs`.
  - [ ] `resetDefaults` restores the role's baseline from `config('permissions')`.

### [RBAC-005] Build Interactive Role & Permission Matrix UI (`Team/Roles/Index.vue`)
- **Status:** `Backlog`
- **Priority:** `High`
- **Files to modify:**
  - Modify: `resources/js/Pages/Team/Roles/Index.vue`
- **Acceptance Criteria:**
  - [ ] Role cards display active enabled rules count (excluding `none`), role badge, and search/filter.
  - [ ] Selected role renders a Module × Action matrix (`View`, `Create`, `Update`, `Delete`, `Export`) grouped by domain.
  - [ ] Each cell has a color-coded scope selector (`None`, `Own`, `Team`, `Company`), plus row-level quick-set buttons.
  - [ ] `super_admin` displays a locked system-owner notice with disabled inputs.
  - [ ] Sticky/header **Save Changes** and **Reset to Defaults** actions with unsaved-changes badge and Inertia flash feedback.
  - [ ] Strict English UI (0 Devanagari characters).

### [RBAC-006] Automated Tests & Live Chrome E2E Verification
- **Status:** `Backlog`
- **Priority:** `High`
- **Files to create:**
  - Create: `tests/Feature/RolePermissionMatrixTest.php`
- **Acceptance Criteria:**
  - [ ] Tests cover: seeding all 12 roles, authorization (403 for non-admin), `super_admin` lockout protection, `admin` self-lockout protection, `PUT /team/roles/{role}/permissions` persistence, `POST /team/roles/{role}/reset-defaults`, and `PermissionService::hasPermission` / `getAccessibleUserIds`.
  - [ ] Full `php artisan test` passes 100%.
  - [ ] `npm run build` passes with 0 errors.
  - [ ] Live Chrome E2E verifies editing, saving, reloading, and resetting a role in `/team/roles` with 0 console/page errors.
