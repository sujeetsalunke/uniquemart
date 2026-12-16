# Roles & Permissions Matrix — Architectural & Implementation Plan

> **Source Reference:** [docs/audits/ERP_AUDIT.md](file:///Users/sujeetsalunke/Sites/unique/docs/audits/ERP_AUDIT.md), [docs/audits/MISSING_FEATURES.md](file:///Users/sujeetsalunke/Sites/unique/docs/audits/MISSING_FEATURES.md)  
> **Status:** `PROPOSED — Awaiting User Approval (Phase C)`  
> **Date:** 2026-12-05

---

## 1. Verified Current State (Codebase Audit)

1. **Database Schema (`roles` & `permissions`):**
   - `roles` (`2026_09_01_000001_create_foundation_tables.php`): `id`, `name` (`unique`), `display_name`, `timestamps`.
   - `permissions`: `id`, `role_id` (`FK -> roles`), `module` (`string 64`), `action` (`string 64`), `scope` (`enum: 'none', 'own', 'team', 'company'`, default `'own'`), `unique(['role_id', 'module', 'action'])`.
   - **No migration needed** — the `permissions` table already supports granular `(role_id, module, action) -> scope` storage.
2. **Roles Seeded (`database/seeders/RoleSeeder.php`):**
   - 12 system roles exist: `super_admin`, `admin`, `sales_manager`, `telecaller`, `sales_executive`, `production_manager`, `designer`, `dispatch`, `accountant`, `customer_support`, `marketing`, `viewer`.
3. **Permissions Gap (`database/seeders/SuperAdminUserSeeder.php`):**
   - Currently, **only `super_admin`** has permissions seeded (`21` modules × `5` actions = `105` rules with `scope = 'company'`).
   - All other **11 standard roles have `0` permission rows** in the `permissions` table.
4. **Controller & Routes (`app/Http/Controllers/Team/RoleController.php`, `routes/web.php`):**
   - Only `GET /team/roles` (`RoleController::index()`) exists, gated by `$this->ensureRoles(['super_admin', 'admin'])`.
   - No `PUT/PATCH` endpoint exists to update or sync permissions, and no "Reset to Defaults" endpoint exists.
5. **Service & Enforcement (`app/Services/PermissionService.php`, `app/Http/Controllers/Controller.php`, `app/Http/Middleware/HandleInertiaRequests.php`):**
   - `PermissionService` implements `getScope(User $user, string $module, string $action = 'view'): string` and `getAccessibleUserIds(...)`, but it is **not called anywhere** in the application.
   - Controllers currently rely on hardcoded `$this->ensureRoles([...])`.
   - `HandleInertiaRequests` shares `auth.user.role` (`id`, `name`, `display_name`), not the user's module/action permissions.
6. **UI (`resources/js/Pages/Team/Roles/Index.vue`):**
   - Currently **read-only**: displays 12 role cards and a flat table of active permission rows for the selected role. Standard roles show `"No explicit module permissions assigned to this role yet."`

---

## 2. Proposed Architecture & Design

### 2.1 Central Permission Catalog (`config/permissions.php` or `PermissionCatalog`)
Define a single source of truth for all **21 modules** and **5 actions** (`view`, `create`, `update`, `delete`, `export`), plus sensible **role-by-role default scopes** (`none`, `own`, `team`, `company`) for all 12 roles:
- **21 Modules:**
  - *CRM & Sales:* `dashboard`, `leads`, `customers`, `quotations`, `orders`
  - *Operations:* `production`, `dispatch`, `inventory`, `payments`
  - *Engagement & Growth:* `whatsapp`, `email`, `marketing`, `analytics`, `reports`
  - *Catalog & Admin:* `categories`, `products`, `masters`, `users`, `roles`, `settings`, `audits`
- **Role Default Matrix Highlights:**
  - `super_admin`: `company` across all 21 × 5 (`105` rules) — **locked / non-downgradable** so owners cannot lock themselves out.
  - `admin`: `company` across operational & setup modules; restricted on `roles` delete if needed or full `company` except `super_admin` mutation.
  - `sales_manager`: `team` / `company` on `leads`, `customers`, `quotations`, `orders`, `reports`, `analytics`; `view` on `products`, `production`, `dispatch`.
  - `telecaller` / `sales_executive`: `own` on `leads`, `customers`, `quotations`, `orders`, `whatsapp`, `email`; `view` (`company`) on `products`, `categories`; `none` on `users`, `roles`, `settings`, `audits`.
  - `production_manager`: `company` on `production`, `inventory`, `orders` (`view`/`update`), `dispatch` (`view`).
  - `designer`: `company` / `own` on `production` (artworks/designs), `orders` (`view`), `products` (`view`).
  - `dispatch`: `company` on `dispatch`, `orders` (`view`/`update`), `inventory` (`view`).
  - `accountant`: `company` on `payments`, `orders` (`view`), `quotations` (`view`), `reports` (`view`/`export`).
  - `customer_support`: `company` on `customers`, `orders` (`view`), `dispatch` (`view`), `whatsapp`, `email`.
  - `marketing`: `company` on `marketing`, `whatsapp`, `email`, `leads` (`view`/`create`/`export`), `analytics` (`view`).
  - `viewer`: `view` (`company`) across business modules, `none` on `create`/`update`/`delete`, `none` on `users`/`roles`/`settings`/`audits`.

### 2.2 Backend Endpoints & Safety Guardrails
1. **`RoleController::index()`:**
   - Pass `roles` (with `permissions`), `modules` (grouped by domain with labels), `actions` (`view`, `create`, `update`, `delete`, `export`), `scopes` (`none`, `own`, `team`, `company`), and `defaultMatrix` flag.
2. **`PUT /team/roles/{role}/permissions` (`RoleController::updatePermissions()`):**
   - Authorized strictly via `$this->ensureRoles(['super_admin', 'admin'])`.
   - **Self-Lockout Protection:** Block editing `super_admin` permissions (return 422/403 with clear message). Also prevent `admin` from removing their own `roles.view` / `roles.update` access.
   - **Validation (`UpdateRolePermissionsRequest`):** Validate `permissions` array of `{ module, action, scope }` against allowed modules, actions, and scopes (`none|own|team|company`).
   - **Atomic Persistence:** Wrap in `DB::transaction()` using `Permission::updateOrCreate(...)` (or upsert) so partial saves never happen.
   - **Audit Trail:** Record change in `audit_logs` (who changed which role's permissions).
3. **`POST /team/roles/{role}/reset-defaults` (`RoleController::resetDefaults()`):**
   - Restores a role's permissions to the central catalog defaults (blocked for `super_admin` since it's always full `company`).
4. **Seeder (`RolePermissionSeeder`):**
   - Idempotent (`updateOrCreate`) seeder called from `DatabaseSeeder` & `SuperAdminUserSeeder` so all 12 roles have complete, predictable baseline rules on fresh or existing databases.

### 2.3 `PermissionService` & Incremental Enforcement (Phased)
- **Phase 1 (This Plan — Matrix + Seeding + Interactive UI + Helper Upgrade):**
  - Enhance `PermissionService` with `hasPermission(User $user, string $module, string $action = 'view'): bool` and `getPermissionsMap(User $user): array` (cached per-request or short-lived cache invalidated on role update).
  - Share `auth.permissions` cleanly in `HandleInertiaRequests` (or expose helper) so frontend UI can optionally inspect permissions without breaking existing `$this->ensureRoles(...)` routes.
- **Phase 2 (Follow-up — Controller/Policy Enforcement):**
  - Incrementally migrate `$this->ensureRoles(...)` and query scoping (`own` / `team` / `company`) in `LeadController`, `QuotationController`, `OrderController`, etc. to consult `PermissionService` — **preserving existing behavior** while unlocking custom role edits.

### 2.4 Interactive Matrix UI (`resources/js/Pages/Team/Roles/Index.vue`)
- **Left / Top Role Selector Cards:** All 12 roles with active rule count (`X / 105 Enabled`), role badge (`Admin Role` / `Standard Role`), and search/filter.
- **Interactive Module × Action Grid:**
  - Rows = 21 modules (grouped into *CRM & Sales*, *Operations*, *Engagement & Growth*, *Catalog & Admin*).
  - Columns = `View`, `Create`, `Update`, `Delete`, `Export`.
  - Each cell = compact scope selector (`None`, `Own`, `Team`, `Company`) color-coded (`slate` = None, `amber` = Own, `blue` = Team, `indigo` = Company).
  - Row-level & Column-level quick-set helpers (e.g., set entire module row to `Company` / `Own` / `None`).
  - `super_admin` shows a clear `"System Owner — Full Company Access (Locked)"` banner with disabled controls.
  - Sticky action bar with **Unsaved Changes** indicator, **Save Permissions** button, and **Reset to Defaults** button (with confirmation).

---

## 3. Options & Trade-Offs

| Option | Description | Trade-Off |
| :--- | :--- | :--- |
| **A (Recommended): Incremental Matrix + Existing `permissions` Table** | Keep existing `(role_id, module, action, scope)` schema, seed all 12 roles, build interactive matrix CRUD + `PermissionService` helpers now; migrate controller enforcement incrementally in Phase 2. | Zero breaking changes to existing `ensureRoles()` routes; immediate visibility & admin configurability; clean rollback. |
| **B: Big-Bang Middleware Replacement** | Replace all `ensureRoles()` calls across 25+ controllers at once with `PermissionService`. | High regression risk across 104 tests and all ERP workflows in one PR. |

**Decision:** Option A — Incremental, reversible, and 100% aligned with `AGENTS.md` Rule 5 & 12.

---

## 4. Risks & Rollback Strategy

- **Risk 1: Admin locks themselves out of `/team/roles`.**
  - *Mitigation:* `super_admin` is immutable; `admin` cannot set `roles.view` or `roles.update` to `none`.
- **Risk 2: Existing tests expect current `ensureRoles()` behavior.**
  - *Mitigation:* Existing `ensureRoles()` checks remain intact in Phase 1; new PHPUnit tests verify matrix seeding, CRUD, validation, lockout guards, and `PermissionService` scope resolution.
- **Risk 3: Stale permission data in UI after save.**
  - *Mitigation:* Inertia `redirect()->back()` reloads `roles.permissions` cleanly and shows a success flash banner.
- **Rollback Strategy:**
  - Zero schema migrations required. Reverting `RoleController`, `RolePermissionSeeder`, `PermissionService`, and `Team/Roles/Index.vue` restores exact prior behavior.

---

## 5. Verification Strategy

1. `php artisan db:seed --class=RolePermissionSeeder` on live MySQL (`unique_crm`) — verify all 12 roles have seeded rules.
2. `php artisan test` — new `RolePermissionMatrixTest` + full existing suite (`104+` tests, 0 failures).
3. `php artisan system:verify` — verify live DB & authenticated routes.
4. `npm run build` — verify 0 Vite/Vue build errors.
5. **Live Chrome E2E** — open `/team/roles`, switch roles, edit a permission scope, save, reload to verify persistence, and test `Reset to Defaults` with 0 console/page errors.
6. **Language Compliance Audit** — 0 Devanagari characters in `app/`, `resources/`, `routes/`.
