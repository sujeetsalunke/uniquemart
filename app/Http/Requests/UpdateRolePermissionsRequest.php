<?php

namespace App\Http\Requests;

use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role?->name, ['super_admin', 'admin'], true);
    }

    public function rules(): array
    {
        $modules = app(PermissionService::class)->getAllModules();
        $actions = config('permissions.actions', ['view', 'create', 'update', 'delete', 'export']);
        $scopes = config('permissions.scopes', ['none', 'own', 'team', 'company']);

        return [
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*.module' => ['required', 'string', Rule::in($modules)],
            'permissions.*.action' => ['required', 'string', Rule::in($actions)],
            'permissions.*.scope' => ['required', 'string', Rule::in($scopes)],
        ];
    }
}
