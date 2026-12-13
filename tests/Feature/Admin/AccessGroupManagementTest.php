<?php

namespace Tests\Feature\Admin;

use App\Models\AccessGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessGroupManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_administrator_creates_a_group_with_roles(): void
    {
        $admin = $this->superAdministratorWith('groups.manage');
        $secretariatRole = Role::create(['name' => 'secretariat', 'guard_name' => 'web']);

        $this->actingAs($admin)
            ->post(route('admin.groups.store'), [
                'name' => 'Admissions',
                'description' => 'Équipe chargée des admissions',
                'role_ids' => [$secretariatRole->id],
            ])
            ->assertRedirect(route('admin.groups.index'));

        $group = AccessGroup::query()->where('name', 'Admissions')->firstOrFail();
        $this->assertModelExists($group);
        $this->assertDatabaseHas('access_group_role', [
            'access_group_id' => $group->id,
            'role_id' => $secretariatRole->id,
        ]);
    }

    public function test_group_management_cannot_assign_the_super_administrator_role(): void
    {
        $admin = $this->superAdministratorWith('groups.manage');
        $superAdministratorRole = Role::findByName('super-administrateur', 'web');

        $this->from(route('admin.groups.index'))
            ->actingAs($admin)
            ->post(route('admin.groups.store'), [
                'name' => 'Groupe protégé',
                'description' => null,
                'role_ids' => [$superAdministratorRole->id],
            ])
            ->assertSessionHasErrors('role_ids.0');

        $this->assertDatabaseMissing('access_groups', ['name' => 'Groupe protégé']);
    }

    public function test_group_with_members_cannot_be_deleted(): void
    {
        $admin = $this->superAdministratorWith('groups.manage');
        $group = AccessGroup::create(['name' => 'Comptabilité']);
        $member = User::factory()->create();
        $member->groups()->attach($group);

        $this->from(route('admin.groups.index'))
            ->actingAs($admin)
            ->delete(route('admin.groups.destroy', $group))
            ->assertSessionHasErrors('group');

        $this->assertModelExists($group);
    }

    public function test_group_management_requires_its_specific_permission(): void
    {
        $role = Role::create(['name' => 'super-administrateur', 'guard_name' => 'web']);
        $adminWithoutPermission = User::factory()->create()->assignRole($role);

        $this->actingAs($adminWithoutPermission)
            ->get(route('admin.groups.index'))
            ->assertForbidden();
    }

    private function superAdministratorWith(string $permissionName): User
    {
        Permission::create(['name' => $permissionName, 'guard_name' => 'web']);
        $role = Role::create(['name' => 'super-administrateur', 'guard_name' => 'web']);
        $role->givePermissionTo($permissionName);

        return User::factory()->create()->assignRole($role);
    }
}
