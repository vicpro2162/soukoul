<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_is_only_available_to_students(): void
    {
        $route = route('etudiant.dashboard');

        $this->actingAs(User::factory()->create())
            ->get($route)
            ->assertForbidden();

        $studentRole = Role::create([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]);
        $student = User::factory()->create();
        $student->assignRole($studentRole);

        $this->actingAs($student)
            ->get($route)
            ->assertOk();
    }

    public function test_student_dashboard_rejects_users_with_another_role(): void
    {
        $teacherRole = Role::create([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $teacher = User::factory()->create();
        $teacher->assignRole($teacherRole);

        $this->actingAs($teacher)
            ->get(route('etudiant.dashboard'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_a_role_dashboard(): void
    {
        $this->get(route('etudiant.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_communication_role_uses_the_canonical_dashboard_route(): void
    {
        $role = Role::create([
            'name' => 'communication',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('communication.dashboard'))
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Communication'));

        $this->get(route('editeur.dashboard'))
            ->assertRedirect(route('communication.dashboard'));
    }
}
