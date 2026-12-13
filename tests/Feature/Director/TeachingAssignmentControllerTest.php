<?php

namespace Tests\Feature\Director;

use App\Models\AccessGroup;
use App\Models\Formation;
use App\Models\Room;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeachingAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_can_assign_and_reassign_one_professor_to_a_subject(): void
    {
        $this->actingAs($this->academicDirector());
        $subject = $this->subject();
        $firstProfessor = $this->professor('Professeur A');
        $secondProfessor = $this->professor('Professeur B');

        $this->post(route('academic-structure.teaching-assignments.store'), [
            'subject_id' => $subject->id,
            'professor_id' => $firstProfessor->id,
        ])->assertRedirect(route('academic-structure.index'));

        $assignment = TeachingAssignment::firstOrFail();
        $this->assertDatabaseHas('teaching_assignments', [
            'id' => $assignment->id,
            'subject_id' => $subject->id,
            'professor_id' => $firstProfessor->id,
        ]);

        $this->get(route('academic-structure.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/StructurePedagogique')
                ->has('professors', 2)
                ->has('teachingAssignments', 1)
                ->where('teachingAssignments.0.subject_label', 'Algèbre')
                ->where('teachingAssignments.0.professor_name', 'Professeur A'));

        $this->put(route('academic-structure.teaching-assignments.update', $assignment), [
            'subject_id' => $subject->id,
            'professor_id' => $secondProfessor->id,
        ])->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseHas('teaching_assignments', [
            'id' => $assignment->id,
            'professor_id' => $secondProfessor->id,
        ]);

        $this->delete(route('academic-structure.teaching-assignments.destroy', $assignment))
            ->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseMissing('teaching_assignments', ['id' => $assignment->id]);
    }

    public function test_subject_can_have_only_one_professor_and_inactive_or_non_professors_are_rejected(): void
    {
        $this->actingAs($this->academicDirector());
        $subject = $this->subject();
        $professor = $this->professor('Professeur A');
        $subject->teachingAssignment()->create(['professor_id' => $professor->id]);

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.teaching-assignments.store'), [
                'subject_id' => $subject->id,
                'professor_id' => $professor->id,
            ])
            ->assertSessionHasErrors('subject_id');

        $inactiveProfessor = $this->professor('Professeur inactif');
        $inactiveProfessor->forceFill(['is_active' => false])->save();
        $regularUser = User::factory()->create();

        foreach ([$inactiveProfessor, $regularUser] as $user) {
            $this->from(route('academic-structure.index'))
                ->post(route('academic-structure.teaching-assignments.store'), [
                    'subject_id' => Subject::create([
                        'teaching_unit_id' => $subject->teaching_unit_id,
                        'name' => 'Matière '.$user->id,
                        'coefficient' => 1.00,
                    ])->id,
                    'professor_id' => $user->id,
                ])
                ->assertSessionHasErrors('professor_id');
        }

        $this->assertDatabaseCount('teaching_assignments', 1);
    }

    public function test_active_professors_in_access_groups_are_available_for_assignment(): void
    {
        $this->actingAs($this->academicDirector());
        $professorRole = Role::create([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $group = AccessGroup::create(['name' => 'Équipe enseignante']);
        $group->roles()->attach($professorRole);
        $groupProfessor = User::factory()->create(['name' => 'Professeur de groupe']);
        $groupProfessor->groups()->attach($group);
        $subject = $this->subject();

        $this->post(route('academic-structure.teaching-assignments.store'), [
            'subject_id' => $subject->id,
            'professor_id' => $groupProfessor->id,
        ])->assertRedirect(route('academic-structure.index'));

        $this->get(route('academic-structure.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('professors.0.name', 'Professeur de groupe')
                ->has('professors', 1)
                ->has('teachingAssignments', 1));
    }

    private function academicDirector(): User
    {
        $role = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::create([
            'name' => 'academic_structure.manage',
            'guard_name' => 'web',
        ]));

        $director = User::factory()->create();
        $director->assignRole($role);

        return $director;
    }

    private function professor(string $name): User
    {
        $role = Role::firstOrCreate([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $professor = User::factory()->create(['name' => $name]);
        $professor->assignRole($role);

        return $professor;
    }

    private function subject(): Subject
    {
        $formation = Formation::create([
            'name' => 'Informatique',
            'is_published' => true,
        ]);
        $room = Room::create([
            'building' => 'Bloc A',
            'code' => '101',
            'type' => 'salle',
        ]);
        $schoolClass = $formation->classes()->create([
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => true,
        ]);
        $teachingUnit = $schoolClass->teachingUnits()->create([
            'name' => 'Mathématiques',
            'credits' => 6,
            'semester_number' => 1,
        ]);

        return $teachingUnit->subjects()->create([
            'name' => 'Algèbre',
            'coefficient' => 2.00,
        ]);
    }
}
