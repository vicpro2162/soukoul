<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Formation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_structure_manager_requires_its_specific_permission(): void
    {
        $this->get(route('academic-structure.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('academic-structure.index'))
            ->assertForbidden();

        $roleWithoutPermission = Role::create([
            'name' => 'directeur-sans-droit',
            'guard_name' => 'web',
        ]);
        $userWithoutPermission = User::factory()->create();
        $userWithoutPermission->assignRole($roleWithoutPermission);
        $this->actingAs($userWithoutPermission)
            ->get(route('academic-structure.index'))
            ->assertForbidden();

        $director = $this->academicDirector();

        $this->actingAs($director)
            ->get(route('academic-structure.index'))
            ->assertOk();
    }

    public function test_custom_role_with_structure_permission_can_open_manager(): void
    {
        $role = Role::create([
            'name' => 'gestionnaire-academique',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::create([
            'name' => 'academic_structure.manage',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('academic-structure.index'))
            ->assertOk();
    }

    public function test_director_can_manage_years_semesters_formations_and_classes(): void
    {
        $this->actingAs($this->academicDirector());

        $this->post(route('academic-structure.years.store'), [
            'label' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
        ])->assertRedirect(route('academic-structure.index'));

        $academicYear = AcademicYear::firstOrFail();

        $this->post(route('academic-structure.semesters.store'), [
            'academic_year_id' => $academicYear->id,
            'number' => 1,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
        ])->assertRedirect(route('academic-structure.index'));

        $this->post(route('academic-structure.formations.store'), [
            'name' => 'Informatique',
            'is_published' => true,
        ])->assertRedirect(route('academic-structure.index'));

        $formation = Formation::firstOrFail();
        $room = $this->room();

        $this->post(route('academic-structure.classes.store'), [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => true,
        ])->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseHas('semesters', [
            'academic_year_id' => $academicYear->id,
            'number' => 1,
        ]);
        $this->assertDatabaseHas('classes', [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => true,
        ]);
    }

    public function test_semester_number_and_dates_are_validated_against_its_academic_year(): void
    {
        $this->actingAs($this->academicDirector());
        $academicYear = AcademicYear::create([
            'label' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
        ]);

        $payload = [
            'academic_year_id' => $academicYear->id,
            'number' => 1,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
        ];

        $this->post(route('academic-structure.semesters.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.semesters.store'), $payload)
            ->assertSessionHasErrors('number');

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.semesters.store'), [
                ...$payload,
                'number' => 2,
                'start_date' => '2027-07-01',
                'end_date' => '2027-07-15',
            ])
            ->assertSessionHasErrors('start_date');
    }

    public function test_formations_and_classes_can_be_saved_as_unpublished(): void
    {
        $this->actingAs($this->academicDirector())
            ->post(route('academic-structure.formations.store'), [
                'name' => 'Comptabilité',
                'is_published' => false,
            ])
            ->assertSessionHasNoErrors();

        $formation = Formation::firstOrFail();
        $room = $this->room();

        $this->post(route('academic-structure.classes.store'), [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => false,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('formations', [
            'id' => $formation->id,
            'is_published' => false,
        ]);
        $this->assertDatabaseHas('classes', [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => false,
        ]);
    }

    public function test_catalog_items_can_be_updated_and_parents_with_children_cannot_be_deleted(): void
    {
        $this->actingAs($this->academicDirector());
        $academicYear = AcademicYear::create([
            'label' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
        ]);
        $formation = Formation::create([
            'name' => 'Informatique',
            'is_published' => false,
        ]);
        $room = $this->room();
        $semester = $academicYear->semesters()->create([
            'number' => 1,
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
        ]);
        $schoolClass = $formation->classes()->create([
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => false,
        ]);

        $this->put(route('academic-structure.years.update', $academicYear), [
            'label' => '2026-2027',
            'start_date' => '2026-08-15',
            'end_date' => '2027-06-30',
        ])->assertRedirect(route('academic-structure.index'));

        $this->put(route('academic-structure.formations.update', $formation), [
            'name' => 'Informatique',
            'is_published' => true,
        ])->assertRedirect(route('academic-structure.index'));

        $this->put(route('academic-structure.classes.update', $schoolClass), [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => true,
        ])->assertRedirect(route('academic-structure.index'));

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.years.destroy', $academicYear))
            ->assertSessionHasErrors('catalog');
        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.formations.destroy', $formation))
            ->assertSessionHasErrors('catalog');

        $this->delete(route('academic-structure.classes.destroy', $schoolClass))
            ->assertRedirect(route('academic-structure.index'));
        $this->delete(route('academic-structure.semesters.destroy', $semester))
            ->assertRedirect(route('academic-structure.index'));
        $this->delete(route('academic-structure.formations.destroy', $formation))
            ->assertRedirect(route('academic-structure.index'));
        $this->delete(route('academic-structure.years.destroy', $academicYear))
            ->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseCount('classes', 0);
        $this->assertDatabaseCount('semesters', 0);
        $this->assertDatabaseCount('formations', 0);
        $this->assertDatabaseCount('academic_years', 0);
    }

    public function test_room_codes_are_unique_per_building_and_classes_require_a_default_room(): void
    {
        $this->actingAs($this->academicDirector())
            ->post(route('academic-structure.rooms.store'), [
                'building' => 'Bloc A',
                'code' => '101',
                'type' => 'salle',
            ])
            ->assertRedirect(route('academic-structure.index'));

        $room = Room::query()->where('building', 'Bloc A')->where('code', '101')->firstOrFail();
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'building' => 'Bloc A',
            'code' => '101',
            'type' => 'salle',
        ]);

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.rooms.store'), [
                'building' => 'Bloc A',
                'code' => '101',
                'type' => 'laboratoire',
            ])
            ->assertSessionHasErrors('code');

        $this->put(route('academic-structure.rooms.update', $room), [
            'building' => 'Bloc A',
            'code' => '101',
            'type' => 'salle',
        ])->assertRedirect(route('academic-structure.index'))
            ->assertSessionHasNoErrors();

        $this->post(route('academic-structure.rooms.store'), [
            'building' => 'Bloc B',
            'code' => '101',
            'type' => 'laboratoire',
        ])->assertRedirect(route('academic-structure.index'))
            ->assertSessionHasNoErrors();

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.rooms.store'), [
                'building' => 'Bloc C',
                'code' => '102',
                'type' => 'amphitheatre',
            ])
            ->assertSessionHasErrors('type');

        $formation = Formation::create([
            'name' => 'Gestion',
            'is_published' => false,
        ]);

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.classes.store'), [
                'formation_id' => $formation->id,
                'level' => 'Licence 1',
                'is_published' => false,
            ])
            ->assertSessionHasErrors('default_room_id');

        $this->assertDatabaseMissing('classes', [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
        ]);

        $this->post(route('academic-structure.classes.store'), [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => false,
        ])->assertRedirect(route('academic-structure.index'))
            ->assertSessionHasNoErrors();

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.rooms.destroy', $room))
            ->assertSessionHasErrors('catalog');

        $this->assertModelExists($room);
        $this->assertDatabaseHas('classes', [
            'formation_id' => $formation->id,
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
        ]);
    }

    public function test_classes_with_teaching_units_cannot_be_deleted(): void
    {
        $this->actingAs($this->academicDirector());
        $formation = Formation::create([
            'name' => 'Comptabilité',
            'is_published' => false,
        ]);
        $room = $this->room();
        $schoolClass = $formation->classes()->create([
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => false,
        ]);
        $schoolClass->teachingUnits()->create([
            'name' => 'Comptabilité générale',
            'credits' => 6,
            'semester_number' => 1,
        ]);

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.classes.destroy', $schoolClass))
            ->assertSessionHasErrors('catalog');

        $this->assertModelExists($schoolClass);
    }

    public function test_structure_page_includes_teaching_units_with_their_subjects(): void
    {
        $director = $this->academicDirector();
        $formation = Formation::create([
            'name' => 'Informatique',
            'is_published' => true,
        ]);
        $room = $this->room();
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
        $teachingUnit->subjects()->create([
            'name' => 'Algèbre',
            'coefficient' => 2.00,
        ]);

        $this->actingAs($director)
            ->get(route('academic-structure.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/StructurePedagogique')
                ->has('teachingUnits', 1)
                ->where('teachingUnits.0.school_class.formation.name', 'Informatique')
                ->where('teachingUnits.0.subjects.0.name', 'Algèbre'));
    }

    private function room(): Room
    {
        return Room::create([
            'building' => 'Bloc A',
            'code' => '101',
            'type' => 'salle',
        ]);
    }

    private function academicDirector(): User
    {
        $role = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        $director = User::factory()->create();
        $director->assignRole($role);
        $role->givePermissionTo(Permission::create([
            'name' => 'academic_structure.manage',
            'guard_name' => 'web',
        ]));

        return $director;
    }
}
