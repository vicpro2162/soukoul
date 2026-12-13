<?php

namespace Tests\Feature\Authorization;

use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAndUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeding_creates_roles_without_demo_accounts(): void
    {
        $this->app->instance('env', 'production');

        $this->app->make(RoleAndUserSeeder::class)->run();

        $this->assertDatabaseCount('roles', 9);
        $this->assertDatabaseHas('roles', [
            'name' => 'communication',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseMissing('roles', ['name' => 'editeur']);
        $this->assertDatabaseCount('users', 0);
    }
}
