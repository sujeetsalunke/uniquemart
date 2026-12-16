<?php

namespace App\Http\Controllers;

use App\Services\PermissionService;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Abort with 403 unless the authenticated user holds one of the allowed role slugs.
     */
    protected function ensureRoles(array $allowedRoles, string $message = 'You do not have permission to perform this action.'): void
    {
        $user = Auth::user();
        $roleName = $user?->role?->name;

        if (! $user || ! in_array($roleName, $allowedRoles, true)) {
            abort(403, $message);
        }
    }

    /**
     * Abort with 403 unless the authenticated user has non-none permission for module/action.
     */
    protected function ensurePermission(string $module, string $action = 'view', string $message = 'You do not have permission to perform this action.'): void
    {
        $user = Auth::user();
        if (! $user || ! app(PermissionService::class)->hasPermission($user, $module, $action)) {
            abort(403, $message);
        }
    }

    /**
     * Abort with 403 unless the authenticated user belongs to the record's company and satisfies owner scope.
     *
     * @param int|array<int, int|null>|null $ownerIds
     */
    protected function ensureRecordScope(string $module, string $action, int|array|null $ownerIds, int $companyId, string $message = 'You do not have permission to access this record.'): void
    {
        $user = Auth::user();
        if (! $user || $companyId !== $user->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        if (! app(PermissionService::class)->canAccessOwner($user, $module, $action, $ownerIds)) {
            abort(403, $message);
        }
    }
}
