<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAccessGroupRequest;
use App\Models\AccessGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class AccessGroupController extends Controller
{
    public function index(): Response
    {
        $roleLabels = config('access_control.roles');

        return Inertia::render('Admin/Groups/Index', [
            'groups' => AccessGroup::query()
                ->with('roles:id,name')
                ->withCount('members')
                ->orderBy('name')
                ->get()
                ->map(fn (AccessGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'description' => $group->description,
                    'memberCount' => $group->members_count,
                    'roleIds' => $group->roles->pluck('id')->values(),
                    'roles' => $group->roles->map(fn (Role $role): array => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'label' => $roleLabels[$role->name] ?? str($role->name)
                            ->replace('-', ' ')
                            ->title()
                            ->toString(),
                    ])->values(),
                ]),
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->where('name', '!=', 'super-administrateur')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'label' => $roleLabels[$role->name] ?? str($role->name)
                        ->replace('-', ' ')
                        ->title()
                        ->toString(),
                ]),
            'status' => session('status'),
        ]);
    }

    public function store(SaveAccessGroupRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $group = AccessGroup::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);
            $group->roles()->sync($validated['role_ids']);
        });

        return to_route('admin.groups.index')->with('status', 'Le groupe a été créé.');
    }

    public function update(SaveAccessGroupRequest $request, AccessGroup $accessGroup): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $accessGroup): void {
            $accessGroup->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);
            $accessGroup->roles()->sync($validated['role_ids']);
        });

        return to_route('admin.groups.index')->with('status', 'Le groupe a été mis à jour.');
    }

    public function destroy(AccessGroup $accessGroup): RedirectResponse
    {
        DB::transaction(function () use ($accessGroup): void {
            $lockedGroup = AccessGroup::query()
                ->lockForUpdate()
                ->findOrFail($accessGroup->getKey());

            if ($lockedGroup->members()->exists()) {
                throw ValidationException::withMessages([
                    'group' => 'Retirez les utilisateurs du groupe avant de le supprimer.',
                ]);
            }

            $lockedGroup->delete();
        });

        return to_route('admin.groups.index')->with('status', 'Le groupe a été supprimé.');
    }
}
