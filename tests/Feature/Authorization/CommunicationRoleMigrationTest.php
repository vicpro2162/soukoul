<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommunicationRoleMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_editor_assignments_and_permissions_are_merged_into_communication(): void
    {
        $legacyRole = Role::create([
            'name' => 'editeur',
            'guard_name' => 'web',
        ]);
        $communicationRole = Role::create([
            'name' => 'communication',
            'guard_name' => 'web',
        ]);
        $permission = Permission::create([
            'name' => 'content.manage',
            'guard_name' => 'web',
        ]);
        $legacyRole->givePermissionTo($permission);
        $legacyUser = User::factory()->create();
        $communicationUser = User::factory()->create();
        $legacyUser->assignRole($legacyRole);
        $communicationUser->assignRole($communicationRole);

        $migration = include database_path(
            'migrations/2026_12_14_000000_migrate_editeur_role_to_communication.php',
        );
        $migration->up();

        $this->assertDatabaseMissing('roles', ['id' => $legacyRole->id]);
        $this->assertSame(
            $communicationRole->id,
            $legacyUser->fresh()->roles()->where('name', 'communication')->value('roles.id'),
        );
        $this->assertSame(
            $communicationRole->id,
            $communicationUser->fresh()->roles()->where('name', 'communication')->value('roles.id'),
        );
        $this->assertTrue(Role::findByName('communication', 'web')->hasPermissionTo('content.manage'));
    }
}
