<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $roles = Role::with('permissions:id,name,slug,module')
            ->where(function ($q) use ($user) {
                $q->whereNull('institution_id');
                if ($user->institution_id) {
                    $q->orWhere('institution_id', $user->institution_id);
                }
            })
            ->orderBy('id')
            ->get();

        return $this->success($roles, 'Roles retrieved.');
    }

    public function permissions(): JsonResponse
    {
        $permissions = Permission::orderBy('module')->orderBy('name')->get();
        return $this->success($permissions, 'Permissions retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $institutionId = $request->user()->isSuperAdmin() ? null : $request->user()->institution_id;
        $slug = Str::slug($validated['name'], '_');

        $role = Role::create([
            'institution_id' => $institutionId,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        if (!empty($validated['permission_ids'])) {
            $role->permissions()->sync($validated['permission_ids']);
        }

        AuditService::log('role.created', Role::class, $role->id, null, $validated);

        return $this->success($role->load('permissions'), 'Role created.', 201);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $user = $request->user();
        if ($role->slug === 'super_admin') {
            return $this->error('Super Admin permissions cannot be restricted.', 422, 'SYSTEM_ROLE_LOCKED');
        }

        if (!$user->isSuperAdmin() && $role->institution_id && $role->institution_id !== $user->institution_id) {
            return $this->error('Unauthorized.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $old = $role->permissions()->pluck('permissions.id')->toArray();
        $role->permissions()->sync($validated['permission_ids']);
        AuditService::log('role.permissions_updated', Role::class, $role->id, ['permission_ids' => $old], ['permission_ids' => $validated['permission_ids']]);

        return $this->success($role->load('permissions'), 'Role permissions updated.');
    }
}
