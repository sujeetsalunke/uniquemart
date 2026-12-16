<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Services\PermissionService;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed baseline permissions for all 12 system roles idempotently.
     */
    public function run(): void
    {
        $permissionService = app(PermissionService::class);

        Role::all()->each(function (Role $role) use ($permissionService) {
            $permissionService->resetRoleDefaults($role);
        });
    }
}
