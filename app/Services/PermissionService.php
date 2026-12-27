<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    /**
     * Get the flat list of all configured module keys.
     *
     * @return array<int, string>
     */
    public function getAllModules(): array
    {
        $modules = [];
        foreach (config('permissions.module_groups', []) as $group) {
            foreach (array_keys($group['modules'] ?? []) as $moduleKey) {
                $modules[] = $moduleKey;
            }
        }

        return $modules;
    }

    /**
     * Evaluate if a user has a specific permission scope for a module and action.
     *
     * @return string 'none'|'own'|'team'|'company'
     */
    public function getScope(User $user, string $module, string $action = 'view'): string
    {
        if ($user->role?->name === 'super_admin') {
            return 'company';
        }

        if (! $user->role_id) {
            return 'none';
        }

        $permission = Permission::where('role_id', $user->role_id)
            ->where('module', $module)
            ->where('action', $action)
            ->first();

        if ($permission) {
            return $permission->scope;
        }

        // Existing roles predate the Email Center modules. Explicit module rows
        // take precedence; until configured, preserve the previous admin access.
        if (in_array($module, ['email_center', 'email_publish', 'email_automation', 'email_dispatch', 'email_smtp'], true)
            && Permission::where('role_id', $user->role_id)->exists()) {
            $settings = $this->getScope($user, 'settings', $action === 'view' ? 'view' : 'update');
            $email = $this->getScope($user, 'email', 'view');
            return $settings === 'company' && $email === 'company' ? 'company' : 'none';
        }

        // Backward-compatible fallback when a role has no seeded DB permission rows yet (e.g., isolated tests)
        if ($user->role && ! Permission::where('role_id', $user->role_id)->exists()) {
            foreach ($this->buildDefaultMatrixForRole($user->role->name) as $row) {
                if ($row['module'] === $module && $row['action'] === $action) {
                    return $row['scope'];
                }
            }
        }

        return 'none';
    }

    /**
     * Check whether a user has non-none access for a given module & action.
     */
    public function hasPermission(User $user, string $module, string $action = 'view'): bool
    {
        return $this->getScope($user, $module, $action) !== 'none';
    }

    /**
     * Build a compact module -> action -> scope map for the user's role.
     *
     * @return array<string, array<string, string>>
     */
    public function getPermissionsMap(User $user): array
    {
        $actions = config('permissions.actions', ['view', 'create', 'update', 'delete', 'export']);
        $modules = $this->getAllModules();
        $isSuperAdmin = $user->role?->name === 'super_admin';

        $rows = (!$isSuperAdmin && $user->role_id)
            ? Permission::where('role_id', $user->role_id)->get()
            : collect();

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->module][$row->action] = $row->scope;
        }
        if (! $isSuperAdmin && $rows->isEmpty() && $user->role) {
            foreach ($this->buildDefaultMatrixForRole($user->role->name) as $row) {
                $indexed[$row['module']][$row['action']] = $row['scope'];
            }
        }

        $map = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $scope = $indexed[$module][$action] ?? null;
                if ($scope === null && in_array($module, ['email_center', 'email_publish', 'email_automation', 'email_dispatch', 'email_smtp'], true)) {
                    $settingsAction = $action === 'view' ? 'view' : 'update';
                    $scope = ($indexed['settings'][$settingsAction] ?? 'none') === 'company'
                        && ($indexed['email']['view'] ?? 'none') === 'company' ? 'company' : 'none';
                }
                $map[$module][$action] = $isSuperAdmin ? 'company' : ($scope ?? 'none');
            }
        }

        return $map;
    }

    /**
     * Resolve default permission rows from config('permissions.defaults') for a role.
     *
     * @return array<int, array{module: string, action: string, scope: string}>
     */
    public function buildDefaultMatrixForRole(string $roleName): array
    {
        $actions = config('permissions.actions', ['view', 'create', 'update', 'delete', 'export']);
        $modules = $this->getAllModules();
        $roleConfig = config("permissions.defaults.{$roleName}", ['_default' => 'none']);
        $baseDefault = $roleConfig['_default'] ?? 'none';

        $rows = [];
        foreach ($modules as $module) {
            $moduleConfig = $roleConfig[$module] ?? $baseDefault;

            foreach ($actions as $action) {
                if (is_string($moduleConfig)) {
                    $scope = $moduleConfig;
                } elseif (is_array($moduleConfig)) {
                    $defaultScopeForModule = is_string($baseDefault) ? $baseDefault : 'none';
                    $scope = $moduleConfig[$action] ?? $defaultScopeForModule;
                } else {
                    $scope = 'none';
                }

                $rows[] = [
                    'module' => $module,
                    'action' => $action,
                    'scope' => $scope,
                ];
            }
        }

        return $rows;
    }

    /**
     * Persist a full permission matrix payload for a role inside a DB transaction.
     *
     * @param array<int, array{module: string, action: string, scope: string}> $items
     */
    public function syncRolePermissions(Role $role, array $items): void
    {
        DB::transaction(function () use ($role, $items) {
            foreach ($items as $item) {
                Permission::updateOrCreate(
                    [
                        'role_id' => $role->id,
                        'module' => $item['module'],
                        'action' => $item['action'],
                    ],
                    [
                        'scope' => $item['scope'],
                    ]
                );
            }
        });
    }

    /**
     * Reset a role's permissions to its configured baseline defaults.
     */
    public function resetRoleDefaults(Role $role): void
    {
        $defaults = $this->buildDefaultMatrixForRole($role->name);
        $this->syncRolePermissions($role, $defaults);
    }

    /**
     * Get list of user IDs that the current user is allowed to access based on RBAC scope.
     *
     * @return array List of Accessible User IDs
     */
    public function getAccessibleUserIds(User $user, string $module, string $action = 'view'): array
    {
        $scope = $this->getScope($user, $module, $action);

        switch ($scope) {
            case 'company':
                return User::where('company_id', $user->company_id)->pluck('id')->toArray();

            case 'team':
                $reportingIds = Employee::where('reporting_manager_id', $user->id)->pluck('user_id')->toArray();

                return array_merge([$user->id], $reportingIds);

            case 'own':
                return [$user->id];

            case 'none':
            default:
                return [];
        }
    }

    /**
     * Check whether a user can access a record owned by $ownerIds under module/action scope.
     *
     * @param int|array<int, int|null>|null $ownerIds
     */
    public function canAccessOwner(User $user, string $module, string $action, int|array|null $ownerIds): bool
    {
        $scope = $this->getScope($user, $module, $action);
        $ids = array_values(array_filter(
            is_array($ownerIds) ? $ownerIds : [$ownerIds],
            fn ($id) => $id !== null
        ));

        return match ($scope) {
            'company' => true,
            'team' => ! empty($ids) && count(array_intersect($ids, $this->getAccessibleUserIds($user, $module, $action))) > 0,
            'own' => in_array($user->id, $ids, true),
            default => false,
        };
    }

    /**
     * Apply RBAC owner visibility filtering to an Eloquent query builder.
     *
     * @param string|array<int, string> $ownerColumns
     */
    public function applyOwnerScope(Builder $query, User $user, string $module, string $action = 'view', string|array $ownerColumns = 'owner_id'): Builder
    {
        $scope = $this->getScope($user, $module, $action);
        $columns = (array) $ownerColumns;

        if ($scope === 'company') {
            return $query;
        }

        if (in_array($scope, ['team', 'own'], true)) {
            $accessibleIds = $this->getAccessibleUserIds($user, $module, $action);

            if (count($columns) === 1) {
                return $query->whereIn($columns[0], $accessibleIds);
            }

            return $query->where(function (Builder $q) use ($columns, $accessibleIds) {
                foreach ($columns as $idx => $col) {
                    if ($idx === 0) {
                        $q->whereIn($col, $accessibleIds);
                    } else {
                        $q->orWhereIn($col, $accessibleIds);
                    }
                }
            });
        }

        return $query->whereRaw('1 = 0');
    }
}
