<?php

namespace Tests\Feature\Director;

use App\Models\Formation;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\TeachingUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeachingUnitControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_can_create_update_and_delete_a_teaching_unit(): void
    {
        $this->actingAs($this->academicDirector());
        $schoolClass = $this->schoolClass();

        $this->post(route('academic-structure.teaching-units.store'), [
            'school_class_id' => $schoolClass->id,
            'name' => 'Mathématiques',
            'credits' => 6,
            'semester_number' => 1,
        ])->assertRedirect(route('academic-structure.index'));

        $teachingUnit = TeachingUnit::firstOrFail();
        $this->assertDatabaseHas('teaching_units', [
            'id' => $teachingUnit->id,
            'school_class_id' => $schoolClass->id,
            'name' => 'Mathématiques',
            'credits' => 6,
            'semester_number' => 1,
        ]);

        $this->put(route('academic-structure.teaching-units.update', $teachingUnit), [
            'school_class_id' => $schoolClass->id,
            'name' => 'Mathématiques appliquées',
            'credits' => 8,
            'semester_number' => 2,
        ])->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseHas('teaching_units', [
            'id' => $teachingUnit->id,
            'name' => 'Mathématiques appliquées',
            'credits' => 8,
            'semester_number' => 2,
        ]);

        $this->delete(route('academic-structure.teaching-units.destroy', $teachingUnit))
            ->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseMissing('teaching_units', ['id' => $teachingUnit->id]);
    }

    public function test_teaching_unit_rejects_invalid_credit_and_semester_values(): void
    {
        $this->actingAs($this->academicDirector());
        $schoolClass = $this->schoolClass();

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.teaching-units.store'), [
                'school_class_id' => $schoolClass->id,
                'name' => 'Mathématiques',
                'credits' => 0,
                'semester_number' => 7,
            ])
            ->assertSessionHasErrors(['credits', 'semester_number']);

        $this->assertDatabaseCount('teaching_units', 0);

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.teaching-units.store'), [
                'school_class_id' => $schoolClass->id,
                'name' => 'Mathématiques',
                'credits' => 1.5,
                'semester_number' => 1,
            ])
            ->assertSessionHasErrors('credits');

        $this->assertDatabaseCount('teaching_units', 0);
    }

    public function test_teaching_unit_cannot_be_deleted_while_it_has_subjects(): void
    {
        $this->actingAs($this->academicDirector());
        $schoolClass = $this->schoolClass();
        $teachingUnit = $schoolClass->teachingUnits()->create([
            'name' => 'Mathématiques',
            'credits' => 6,
            'semester_number' => 1,
        ]);
        $teachingUnit->subjects()->create([
            'name' => 'Algèbre',
            'coefficient' => 2.00,
        ]);

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.teaching-units.destroy', $teachingUnit))
            ->assertSessionHasErrors('catalog');

        $this->assertModelExists($teachingUnit);
        $this->assertDatabaseCount('subjects', 1);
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

    private function schoolClass(): SchoolClass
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

        return $formation->classes()->create([
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => true,
        ]);
    }
}
