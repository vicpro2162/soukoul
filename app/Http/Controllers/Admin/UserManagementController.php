<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveManagedUserRequest;
use App\Mail\TemporaryAccountCredentials;
use App\Models\AccessGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users/Index', [
            'users' => User::query()
                ->with(['roles:id,name', 'groups.roles:id,name'])
                ->orderBy('name')
                ->paginate(20)
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'isActive' => $user->is_active,
                    'mustChangeCredentials' => $user->must_change_credentials,
                    'credentialsExpireAt' => $user->temporary_credentials_expires_at?->toIso8601String(),
                    'directRoles' => $user->roles->map(fn (Role $role): array => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'label' => $this->roleLabel($role->name),
                    ])->values(),
                    'inheritedRoles' => $user->groups
                        ->flatMap(fn (AccessGroup $group) => $group->roles)
                        ->unique('id')
                        ->map(fn (Role $role): array => [
                            'id' => $role->id,
                            'name' => $role->name,
                            'label' => $this->roleLabel($role->name),
                        ])->values(),
                    'groups' => $user->groups->map(fn (AccessGroup $group): array => [
                        'id' => $group->id,
                        'name' => $group->name,
                    ])->values(),
                    'roleIds' => $user->roles->pluck('id')->values(),
                    'groupIds' => $user->groups->pluck('id')->values(),
                ]),
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'label' => $this->roleLabel($role->name),
                ]),
            'groups' => AccessGroup::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'currentUserId' => request()->user()->id,
            'status' => session('status'),
        ]);
    }

    public function store(SaveManagedUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $temporaryPassword = Str::password(24);

        $user = DB::transaction(function () use ($validated, $temporaryPassword): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $temporaryPassword,
            ]);
            $user->forceFill([
                'must_change_credentials' => true,
                'temporary_credentials_expires_at' => now()->addHours(24),
            ])->save();
            $user->syncRoles($validated['role_ids']);
            $user->groups()->sync($validated['group_ids']);

            return $user;
        });

        Mail::to($user->email)->send(new TemporaryAccountCredentials(
            name: $user->name,
            email: $user->email,
            temporaryPassword: $temporaryPassword,
        ));

        return to_route('admin.users.index')->with('status', 'Le compte a été créé et ses identifiants provisoires ont été envoyés.');
    }

    public function update(SaveManagedUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $wasSuperAdministrator = $user->hasDirectRole('super-administrateur');

        if ($request->user()->is($user)) {
            $currentRoleIds = $user->roles()->pluck('roles.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
            $currentGroupIds = $user->groups()->pluck('access_groups.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
            $requestedRoleIds = collect($validated['role_ids'])->map(fn ($id): int => (int) $id)->sort()->values()->all();
            $requestedGroupIds = collect($validated['group_ids'])->map(fn ($id): int => (int) $id)->sort()->values()->all();

            if (
                $requestedRoleIds !== $currentRoleIds
                || $requestedGroupIds !== $currentGroupIds
            ) {
                throw ValidationException::withMessages([
                    'role_ids' => 'Vous ne pouvez pas modifier vos propres affectations d’accès.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $user, $wasSuperAdministrator): void {
            if ($user->email !== $validated['email']) {
                $user->email_verified_at = null;
            }

            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ])->save();

            $user->syncRoles($validated['role_ids']);
            $user->groups()->sync($validated['group_ids']);

            if ($wasSuperAdministrator || $user->hasDirectRole('super-administrateur')) {
                $this->assertActiveSuperAdministratorExists();
            }
        });

        return to_route('admin.users.index')->with('status', 'Le compte a été mis à jour.');
    }

    public function updateActivation(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $isActive = (bool) $validated['is_active'];

        if (! $isActive && $request->user()->is($user)) {
            throw ValidationException::withMessages([
                'is_active' => 'Vous ne pouvez pas désactiver votre propre compte.',
            ]);
        }

        DB::transaction(function () use ($user, $isActive): void {
            $user->forceFill(['is_active' => $isActive])->save();

            if (! $isActive && $user->hasDirectRole('super-administrateur')) {
                $this->assertActiveSuperAdministratorExists();
            }
        });

        return to_route('admin.users.index')->with(
            'status',
            $isActive ? 'Le compte a été activé.' : 'Le compte a été désactivé.',
        );
    }

    public function resendCredentials(User $user): RedirectResponse
    {
        if (! $user->is_active || ! $user->must_change_credentials) {
            throw ValidationException::withMessages([
                'credentials' => 'Ce compte ne peut pas recevoir de nouveaux identifiants provisoires.',
            ]);
        }

        $temporaryPassword = Str::password(24);
        $expiresAt = now()->addHours(24);

        DB::transaction(function () use ($user, $temporaryPassword, $expiresAt): void {
            $user->forceFill([
                'password' => $temporaryPassword,
                'temporary_credentials_expires_at' => $expiresAt,
            ])->save();
        });

        Mail::to($user->email)->send(new TemporaryAccountCredentials(
            name: $user->name,
            email: $user->email,
            temporaryPassword: $temporaryPassword,
        ));

        return to_route('admin.users.index')->with('status', 'De nouveaux identifiants provisoires ont été envoyés.');
    }

    private function assertActiveSuperAdministratorExists(): void
    {
        $activeSuperAdministrators = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'super-administrateur')
                ->where('guard_name', 'web'))
            ->lockForUpdate()
            ->get(['users.id']);

        if ($activeSuperAdministrators->isEmpty()) {
            throw ValidationException::withMessages([
                'role_ids' => 'Au moins un super-administrateur actif doit être conservé.',
            ]);
        }
    }

    private function roleLabel(string $roleName): string
    {
        $labels = config('access_control.roles');

        return $labels[$roleName] ?? str($roleName)->replace('-', ' ')->title()->toString();
    }
}
