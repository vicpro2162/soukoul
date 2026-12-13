<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function index(): Response
    {
        $roleLabels = config('access_control.roles');
        $permissionCatalog = config('access_control.permissions');

        return Inertia::render('Admin/Roles/Index', [
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->withCount('users')
                ->with('permissions:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'label' => $roleLabels[$role->name] ?? str($role->name)->replace('-', ' ')->title()->toString(),
                    'userCount' => $role->users_count,
                    'permissions' => $role->permissions->pluck('name')->values(),
                    'isSystem' => array_key_exists($role->name, $roleLabels),
                    'isProtected' => $role->name === 'super-administrateur',
                ]),
            'permissionGroups' => collect($permissionCatalog)
                ->map(fn (array $permission, string $name): array => [
                    ...$permission,
                    'name' => $name,
                ])
                ->groupBy('module')
                ->map(fn ($permissions, string $module): array => [
                    'module' => $module,
                    'permissions' => $permissions->values(),
                ])
                ->values(),
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/\A[a-z][a-z0-9-]*\z/',
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string',
                Rule::in(array_keys(config('access_control.permissions'))),
            ],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($validated['permissions'] ?? []);

        return to_route('admin.roles.index')->with('status', 'Le rôle a été créé.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === 'super-administrateur', 403);

        $isSystemRole = array_key_exists($role->name, config('access_control.roles'));
        $nameRules = [
            'required',
            'string',
            'max:100',
            'regex:/\A[a-z][a-z0-9-]*\z/',
            Rule::unique('roles', 'name')
                ->where('guard_name', 'web')
                ->ignore($role->id),
        ];

        if ($isSystemRole) {
            $nameRules[] = Rule::in([$role->name]);
        }

        $validated = $request->validate([
            'name' => $nameRules,
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'string',
                Rule::in(array_keys(config('access_control.permissions'))),
            ],
        ]);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions']);

        return to_route('admin.roles.index')->with('status', 'Les permissions du rôle ont été mises à jour.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if(array_key_exists($role->name, config('access_control.roles')), 403);

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Ce rôle est encore attribué à des utilisateurs. Retirez d’abord ces affectations.',
            ]);
        }

        $role->delete();

        return to_route('admin.roles.index')->with('status', 'Le rôle a été supprimé.');
    }
}
