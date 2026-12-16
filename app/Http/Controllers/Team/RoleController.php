<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateRolePermissionsRequest;
use App\Models\Role;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $this->ensureRoles(['super_admin', 'admin']);

        $roles = Role::with('permissions')->orderBy('id')->get();

        return Inertia::render('Team/Roles/Index', [
            'roles' => $roles,
            'moduleGroups' => config('permissions.module_groups', []),
            'actions' => config('permissions.actions', ['view', 'create', 'update', 'delete', 'export']),
            'scopes' => config('permissions.scopes', ['none', 'own', 'team', 'company']),
        ]);
    }

    public function updatePermissions(
        UpdateRolePermissionsRequest $request,
        Role $role,
        PermissionService $permissionService
    ): RedirectResponse {
        $this->ensureRoles(['super_admin', 'admin']);

        if ($role->name === 'super_admin') {
            abort(403, 'Super Admin permissions are locked and cannot be modified.');
        }

        $items = $request->validated('permissions');

        // Prevent Admin self-lockout from Roles & Permissions management
        if ($role->name === 'admin') {
            foreach ($items as $item) {
                if ($item['module'] === 'roles' && in_array($item['action'], ['view', 'update'], true) && $item['scope'] === 'none') {
                    throw ValidationException::withMessages([
                        'permissions' => 'The Admin role must retain view and update access for Roles & Permissions.',
                    ]);
                }
            }
        }

        $permissionService->syncRolePermissions($role, $items);

        Log::info('Role permissions updated', [
            'actor_id' => Auth::id(),
            'role_id' => $role->id,
            'role_name' => $role->name,
            'rules_count' => count($items),
        ]);

        return back()->with('success', "Permissions updated for {$role->display_name}.");
    }

    public function resetDefaults(Role $role, PermissionService $permissionService): RedirectResponse
    {
        $this->ensureRoles(['super_admin', 'admin']);

        if ($role->name === 'super_admin') {
            abort(403, 'Super Admin permissions are locked and always have full company access.');
        }

        $permissionService->resetRoleDefaults($role);

        Log::info('Role permissions reset to defaults', [
            'actor_id' => Auth::id(),
            'role_id' => $role->id,
            'role_name' => $role->name,
        ]);

        return back()->with('success', "Permissions reset to defaults for {$role->display_name}.");
    }
}
