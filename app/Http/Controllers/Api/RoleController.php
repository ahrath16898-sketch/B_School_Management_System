<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Role::query()->orderBy('name');
        $this->applySearch($query, $request, ['name']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'guard_name' => ['sometimes', 'string', 'max:50'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => $validated['guard_name'] ?? 'api',
        ]);

        return $this->created($role, 'Role created');
    }

    public function show(Role $role): JsonResponse
    {
        return $this->success($role->load('users'));
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'guard_name' => ['sometimes', 'string', 'max:50'],
        ]);

        $role->update($validated);

        return $this->success($role, 'Role updated');
    }

    public function destroy(Role $role): JsonResponse
    {
        $role->delete();

        return $this->success(null, 'Role deleted');
    }
}
