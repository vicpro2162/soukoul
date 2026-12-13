<?php

namespace Tests\Feature\Authorization;

use App\Models\AccessGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GroupRoleInheritanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_roles_and_permissions_are_inherited_without_replacing_direct_roles(): void
    {
        $permission = Permission::create(['name' => 'admissions.view', 'guard_name' => 'web']);
        $secretariatRole = Role::create(['name' => 'secretariat', 'guard_name' => 'web']);
        $secretariatRole->givePermissionTo($permission);
        $teacherRole = Role::create(['name' => 'professeur', 'guard_name' => 'web']);
        $group = AccessGroup::create(['name' => 'Équipe pédagogique']);
        $group->roles()->attach($secretariatRole);
        $user = User::factory()->create()->assignRole($teacherRole);
        $user->groups()->attach($group);

        $this->assertTrue($user->hasRole('professeur'));
        $this->assertTrue($user->hasRole('secretariat'));
        $this->assertTrue($user->hasExactRoles(['professeur', 'secretariat']));
        $this->assertFalse($user->hasExactRoles('secretariat'));
        $this->assertTrue($user->hasPermissionTo('admissions.view'));
        $this->assertTrue($user->getPermissionsViaRoles()->contains('name', 'admissions.view'));

        $this->actingAs($user)
            ->get(route('secretariat.dashboard'))
            ->assertOk();

        $user->groups()->detach($group);
        $user->unsetRelation('groups')->unsetRelation('roles');

        $this->assertTrue($user->hasRole('professeur'));
        $this->assertFalse($user->hasRole('secretariat'));
        $this->assertFalse($user->hasPermissionTo('admissions.view'));

        $this->actingAs($user)
            ->get(route('secretariat.dashboard'))
            ->assertForbidden();
    }
}
