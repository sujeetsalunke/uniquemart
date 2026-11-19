<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Permission;
use App\Models\User;

class PermissionService
{
    /**
     * Evaluate if a user has a specific permission scope for a module and action.
     *
     * @return string 'none'|'own'|'team'|'company'
     */
    public function getScope(User $user, string $module, string $action = 'view'): string
    {
        $permission = Permission::where('role_id', $user->role_id)
            ->where('module', $module)
            ->where('action', $action)
            ->first();

        return $permission ? $permission->scope : 'none';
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
                // Access all users in the same tenant company
                return User::where('company_id', $user->company_id)->pluck('id')->toArray();

            case 'team':
                // Access self + all direct/indirect reporting employees
                $reportingIds = Employee::where('reporting_manager_id', $user->id)->pluck('user_id')->toArray();

                return array_merge([$user->id], $reportingIds);

            case 'own':
                // Access self only
                return [$user->id];

            case 'none':
            default:
                return [];
        }
    }
}
