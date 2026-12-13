<?php

namespace Tests\Feature\Authorization;

use App\Models\AccessGroup;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_administrators_with_the_management_permission_can_access_roles(): void
    {
        $this->get(route('admin.roles.index'))
            ->assertRedirect(route('login'));

        $permission = Permission::create([
            'name' => 'roles.manage',
            'guard_name' => 'web',
        ]);
        $teacherRole = Role::create([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $teacherRole->givePermissionTo($permission);

        $this->actingAs(User::factory()->create()->assignRole($teacherRole))
            ->get(route('admin.roles.index'))
            ->assertForbidden();

        $admin = $this->superAdministrator();

        $this->actingAs($admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Roles/Index')
                ->has('roles')
                ->has('permissionGroups'));
    }

    public function test_super_administrator_can_create_update_and_delete_custom_roles(): void
    {
        $admin = $this->superAdministrator();

        Permission::create([
            'name' => 'admissions.view',
            'guard_name' => 'web',
        ]);
        Permission::create([
            'name' => 'admissions.review',
            'guard_name' => 'web',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'assistant-admissions',
                'permissions' => ['admissions.view'],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::findByName('assistant-admissions', 'web');
        $this->assertTrue($role->hasPermissionTo('admissions.view'));

        $this->put(route('admin.roles.update', $role), [
            'name' => 'assistant-admissions',
            'permissions' => ['admissions.review'],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertFalse($role->fresh()->hasPermissionTo('admissions.view'));
        $this->assertTrue($role->fresh()->hasPermissionTo('admissions.review'));

        $this->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'));

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_system_roles_cannot_be_renamed_or_deleted_and_assigned_roles_cannot_be_deleted(): void
    {
        $admin = $this->superAdministrator();
        $director = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        $customRole = Role::create([
            'name' => 'assistant',
            'guard_name' => 'web',
        ]);
        User::factory()->create()->assignRole($customRole);

        $this->actingAs($admin)
            ->put(route('admin.roles.update', $director), [
                'name' => 'directeur',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('name');

        $this->delete(route('admin.roles.destroy', $director))
            ->assertForbidden();

        $this->from(route('admin.roles.index'))
            ->delete(route('admin.roles.destroy', $customRole))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $director->id, 'name' => 'directeur-academique']);
        $this->assertDatabaseHas('roles', ['id' => $customRole->id, 'name' => 'assistant']);
    }

    public function test_custom_role_assigned_to_a_group_cannot_be_deleted(): void
    {
        $admin = $this->superAdministrator();
        $customRole = Role::create([
            'name' => 'assistant',
            'guard_name' => 'web',
        ]);
        $group = AccessGroup::create(['name' => 'Admissions']);
        $group->roles()->attach($customRole);

        $this->from(route('admin.roles.index'))
            ->actingAs($admin)
            ->delete(route('admin.roles.destroy', $customRole))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $customRole->id, 'name' => 'assistant']);
    }

    public function test_permission_catalog_seeder_grants_role_defaults_and_super_administrator_all_permissions(): void
    {
        $this->seed(AccessControlSeeder::class);
        $this->seed(AccessControlSeeder::class);

        $adminRole = Role::findByName('super-administrateur', 'web');
        $secretariatRole = Role::findByName('secretariat', 'web');

        $this->assertCount(count(config('access_control.permissions')), $adminRole->permissions);
        $this->assertTrue($secretariatRole->hasPermissionTo('admissions.review'));
        $this->assertFalse($secretariatRole->hasPermissionTo('finances.manage'));
        $this->assertDatabaseCount('permissions', count(config('access_control.permissions')));
    }

    private function superAdministrator(): User
    {
        $role = Role::create([
            'name' => 'super-administrateur',
            'guard_name' => 'web',
        ]);
        $permission = Permission::firstOrCreate([
            'name' => 'roles.manage',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        return User::factory()->create()->assignRole($role);
    }
}
