<?php

namespace Tests\Feature\Director;

use App\Models\Formation;
use App\Models\Room;
use App\Models\Subject;
use App\Models\TeachingUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SubjectControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_can_create_update_and_delete_a_subject(): void
    {
        $this->actingAs($this->academicDirector());
        $teachingUnit = $this->teachingUnit();

        $this->post(route('academic-structure.subjects.store'), [
            'teaching_unit_id' => $teachingUnit->id,
            'name' => 'Algèbre',
            'coefficient' => '2.50',
        ])->assertRedirect(route('academic-structure.index'));

        $subject = Subject::firstOrFail();
        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'teaching_unit_id' => $teachingUnit->id,
            'name' => 'Algèbre',
            'coefficient' => '2.50',
        ]);

        $this->put(route('academic-structure.subjects.update', $subject), [
            'teaching_unit_id' => $teachingUnit->id,
            'name' => 'Algèbre linéaire',
            'coefficient' => '3.25',
        ])->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'name' => 'Algèbre linéaire',
            'coefficient' => '3.25',
        ]);

        $this->delete(route('academic-structure.subjects.destroy', $subject))
            ->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseMissing('subjects', ['id' => $subject->id]);
    }

    public function test_subject_rejects_non_positive_or_over_precision_coefficients(): void
    {
        $this->actingAs($this->academicDirector());
        $teachingUnit = $this->teachingUnit();

        foreach (['0', '-1.25', '1.234', '100.00'] as $coefficient) {
            $this->from(route('academic-structure.index'))
                ->post(route('academic-structure.subjects.store'), [
                    'teaching_unit_id' => $teachingUnit->id,
                    'name' => 'Algèbre',
                    'coefficient' => $coefficient,
                ])
                ->assertSessionHasErrors('coefficient');
        }

        $this->assertDatabaseCount('subjects', 0);
    }

    public function test_subject_cannot_be_deleted_while_a_professor_is_assigned(): void
    {
        $this->actingAs($this->academicDirector());
        $teachingUnit = $this->teachingUnit();
        $subject = $teachingUnit->subjects()->create([
            'name' => 'Algèbre',
            'coefficient' => 2.00,
        ]);
        $professorRole = Role::create([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $professor = User::factory()->create();
        $professor->assignRole($professorRole);
        $subject->teachingAssignment()->create(['professor_id' => $professor->id]);

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.subjects.destroy', $subject))
            ->assertSessionHasErrors('catalog');

        $this->assertModelExists($subject);
        $this->assertDatabaseCount('teaching_assignments', 1);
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

    private function teachingUnit(): TeachingUnit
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

        return $schoolClass->teachingUnits()->create([
            'name' => 'Mathématiques',
            'credits' => 6,
            'semester_number' => 1,
        ]);
    }
}
