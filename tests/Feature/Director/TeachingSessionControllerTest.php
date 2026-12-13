<?php

namespace Tests\Feature\Director;

use App\Models\AcademicYear;
use App\Models\AccessGroup;
use App\Models\Formation;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Models\TeachingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeachingSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_can_plan_a_session_using_the_classes_default_room(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $professor = $this->professor('Professeur A');
        $classData = $this->schoolClassWithAssignment('Gestion', $professor);

        $this->actingAs($director)
            ->post(route('timetable.sessions.store'), $this->sessionPayload(
                $semester,
                $classData['schoolClass'],
                $classData['assignment'],
                null,
            ))
            ->assertRedirect(route('timetable.index', ['semester_id' => $semester->id]))
            ->assertSessionHas('success', 'Séance planifiée.');

        $session = TeachingSession::firstOrFail();
        $this->assertDatabaseHas('teaching_sessions', [
            'id' => $session->id,
            'semester_id' => $semester->id,
            'school_class_id' => $classData['schoolClass']->id,
            'teaching_assignment_id' => $classData['assignment']->id,
            'room_id' => $classData['defaultRoom']->id,
            'session_type' => 'cours',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);

        $this->get(route('timetable.index', ['semester_id' => $semester->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Director/Timetable/Index')
                ->where('selectedSemesterId', $semester->id)
                ->has('sessions', 1)
                ->where('sessions.0.dayLabel', 'Lundi')
                ->where('sessions.0.subjectName', 'Gestion — Matière')
                ->where('sessions.0.professorName', 'Professeur A')
                ->where('sessions.0.roomLabel', 'Bloc Gestion — 101'));
    }

    public function test_active_professor_in_an_access_group_can_be_scheduled(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $professorRole = Role::create([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $group = AccessGroup::create(['name' => 'Enseignants']);
        $group->roles()->attach($professorRole);
        $professor = User::factory()->create(['name' => 'Professeur de groupe']);
        $professor->groups()->attach($group);
        $classData = $this->schoolClassWithAssignment('Comptabilité', $professor);

        $this->actingAs($director)
            ->post(route('timetable.sessions.store'), $this->sessionPayload(
                $semester,
                $classData['schoolClass'],
                $classData['assignment'],
                $classData['defaultRoom']->id,
            ))
            ->assertRedirect(route('timetable.index', ['semester_id' => $semester->id]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('teaching_sessions', 1);
    }

    public function test_session_rejects_an_assignment_from_another_class(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $professor = $this->professor('Professeur A');
        $firstClass = $this->schoolClassWithAssignment('Gestion', $professor);
        $secondClass = $this->schoolClassWithAssignment('Informatique', $professor);

        $this->actingAs($director)
            ->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), $this->sessionPayload(
                $semester,
                $secondClass['schoolClass'],
                $firstClass['assignment'],
                $secondClass['defaultRoom']->id,
            ))
            ->assertSessionHasErrors('teaching_assignment_id');

        $this->assertDatabaseCount('teaching_sessions', 0);
    }

    public function test_session_rejects_end_time_that_is_not_after_start_time(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $classData = $this->schoolClassWithAssignment('Gestion', $this->professor('Professeur A'));

        $this->actingAs($director)
            ->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), [
                ...$this->sessionPayload(
                    $semester,
                    $classData['schoolClass'],
                    $classData['assignment'],
                    $classData['defaultRoom']->id,
                ),
                'end_time' => '08:00',
            ])
            ->assertSessionHasErrors('end_time');

        $this->assertDatabaseCount('teaching_sessions', 0);
    }

    public function test_session_rejects_sunday_and_unknown_session_type(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $classData = $this->schoolClassWithAssignment('Gestion', $this->professor('Professeur A'));
        $payload = $this->sessionPayload(
            $semester,
            $classData['schoolClass'],
            $classData['assignment'],
            $classData['defaultRoom']->id,
        );

        $this->actingAs($director)
            ->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), [...$payload, 'day_of_week' => 7])
            ->assertSessionHasErrors('day_of_week');

        $this->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), [...$payload, 'session_type' => 'conference'])
            ->assertSessionHasErrors('session_type');

        $this->assertDatabaseCount('teaching_sessions', 0);
    }

    public function test_overlapping_sessions_using_the_same_professor_are_rejected(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $professor = $this->professor('Professeur partagé');
        $firstClass = $this->schoolClassWithAssignment('Gestion', $professor);
        $secondClass = $this->schoolClassWithAssignment('Informatique', $professor);
        $this->createSession($semester, $firstClass);

        $this->actingAs($director)
            ->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), [
                ...$this->sessionPayload(
                    $semester,
                    $secondClass['schoolClass'],
                    $secondClass['assignment'],
                    $secondClass['defaultRoom']->id,
                ),
                'start_time' => '08:30',
                'end_time' => '09:30',
            ])
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('teaching_sessions', 1);
    }

    public function test_overlapping_sessions_using_the_same_room_are_rejected(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $firstClass = $this->schoolClassWithAssignment('Gestion', $this->professor('Professeur A'));
        $secondClass = $this->schoolClassWithAssignment('Informatique', $this->professor('Professeur B'));
        $this->createSession($semester, $firstClass);

        $this->actingAs($director)
            ->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), [
                ...$this->sessionPayload(
                    $semester,
                    $secondClass['schoolClass'],
                    $secondClass['assignment'],
                    $firstClass['defaultRoom']->id,
                ),
                'start_time' => '08:30',
                'end_time' => '09:30',
            ])
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('teaching_sessions', 1);
    }

    public function test_overlapping_sessions_for_the_same_class_are_rejected_and_adjacent_sessions_are_allowed(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $classData = $this->schoolClassWithAssignment('Gestion', $this->professor('Professeur A'));
        $otherAssignment = $this->assignmentForClass(
            $classData['schoolClass'],
            $this->professor('Professeur B'),
            'Deuxième matière',
        );
        $alternateRoom = Room::create([
            'building' => 'Bloc Annexe',
            'code' => '201',
            'type' => 'salle',
        ]);
        $this->createSession($semester, $classData);

        $this->actingAs($director)
            ->from(route('timetable.index', ['semester_id' => $semester->id]))
            ->post(route('timetable.sessions.store'), [
                ...$this->sessionPayload(
                    $semester,
                    $classData['schoolClass'],
                    $otherAssignment,
                    $alternateRoom->id,
                ),
                'start_time' => '08:30',
                'end_time' => '09:30',
            ])
            ->assertSessionHasErrors('start_time');

        $this->post(route('timetable.sessions.store'), [
            ...$this->sessionPayload(
                $semester,
                $classData['schoolClass'],
                $classData['assignment'],
                $classData['defaultRoom']->id,
            ),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ])->assertRedirect(route('timetable.index', ['semester_id' => $semester->id]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('teaching_sessions', 2);
    }

    public function test_scheduled_assignment_semester_and_room_cannot_be_removed_or_reassigned(): void
    {
        $director = $this->academicDirector();
        $semester = $this->semester();
        $professor = $this->professor('Professeur A');
        $classData = $this->schoolClassWithAssignment('Gestion', $professor);
        $alternateRoom = Room::create([
            'building' => 'Bloc Annexe',
            'code' => '201',
            'type' => 'salle',
        ]);
        $this->createSession($semester, $classData, $alternateRoom);
        $replacementProfessor = $this->professor('Professeur B');
        $otherClassData = $this->schoolClassWithAssignment('Informatique', $replacementProfessor);

        $this->actingAs($director)
            ->from(route('academic-structure.index'))
            ->put(route('academic-structure.subjects.update', $classData['assignment']->subject), [
                'teaching_unit_id' => $otherClassData['assignment']->subject->teaching_unit_id,
                'name' => $classData['assignment']->subject->name,
                'coefficient' => '2.00',
            ])
            ->assertSessionHasErrors('catalog');

        $this->from(route('academic-structure.index'))
            ->put(route('academic-structure.teaching-assignments.update', $classData['assignment']), [
                'subject_id' => $classData['assignment']->subject_id,
                'professor_id' => $replacementProfessor->id,
            ])
            ->assertSessionHasErrors('catalog');

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.teaching-assignments.destroy', $classData['assignment']))
            ->assertSessionHasErrors('catalog');

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.semesters.destroy', $semester))
            ->assertSessionHasErrors('catalog');

        $this->from(route('academic-structure.index'))
            ->delete(route('academic-structure.rooms.destroy', $alternateRoom))
            ->assertSessionHasErrors('catalog');

        $this->assertDatabaseHas('teaching_assignments', [
            'id' => $classData['assignment']->id,
            'professor_id' => $professor->id,
        ]);
        $this->assertModelExists($semester);
        $this->assertModelExists($alternateRoom);
        $this->assertDatabaseCount('teaching_sessions', 1);
    }

    public function test_timetable_routes_require_a_director_with_the_timetable_permission(): void
    {
        $this->get(route('timetable.index'))
            ->assertRedirect(route('login'));

        $studentRole = Role::create([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]);
        $student = User::factory()->create();
        $student->assignRole($studentRole);

        $this->actingAs($student)
            ->get(route('timetable.index'))
            ->assertForbidden();

        $directorRole = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        $directorWithoutPermission = User::factory()->create();
        $directorWithoutPermission->assignRole($directorRole);

        $this->actingAs($directorWithoutPermission)
            ->get(route('timetable.index'))
            ->assertForbidden();
    }

    private function academicDirector(): User
    {
        $role = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        foreach (['academic_structure.manage', 'timetable.manage'] as $permissionName) {
            $role->givePermissionTo(Permission::create([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $director = User::factory()->create();
        $director->assignRole($role);

        return $director;
    }

    private function semester(): Semester
    {
        $academicYear = AcademicYear::create([
            'label' => '2040-2041',
            'start_date' => '2040-09-01',
            'end_date' => '2041-06-30',
        ]);

        return $academicYear->semesters()->create([
            'number' => 1,
            'start_date' => '2040-09-01',
            'end_date' => '2041-01-31',
        ]);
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

    /**
     * @return array{schoolClass: SchoolClass, defaultRoom: Room, assignment: TeachingAssignment}
     */
    private function schoolClassWithAssignment(string $name, User $professor): array
    {
        $formation = Formation::create([
            'name' => $name,
            'is_published' => true,
        ]);
        $defaultRoom = Room::create([
            'building' => 'Bloc '.$name,
            'code' => '101',
            'type' => 'salle',
        ]);
        $schoolClass = $formation->classes()->create([
            'level' => 'Licence 1',
            'default_room_id' => $defaultRoom->id,
            'is_published' => true,
        ]);

        return [
            'schoolClass' => $schoolClass,
            'defaultRoom' => $defaultRoom,
            'assignment' => $this->assignmentForClass($schoolClass, $professor, $name.' — Matière'),
        ];
    }

    private function assignmentForClass(SchoolClass $schoolClass, User $professor, string $subjectName): TeachingAssignment
    {
        $teachingUnit = $schoolClass->teachingUnits()->create([
            'name' => 'UE '.$subjectName,
            'credits' => 6,
            'semester_number' => 1,
        ]);
        $subject = $teachingUnit->subjects()->create([
            'name' => $subjectName,
            'coefficient' => 2.00,
        ]);

        return $subject->teachingAssignment()->create([
            'professor_id' => $professor->id,
        ]);
    }

    /**
     * @param  array{schoolClass: SchoolClass, defaultRoom: Room, assignment: TeachingAssignment}  $classData
     */
    private function createSession(Semester $semester, array $classData, ?Room $room = null): TeachingSession
    {
        return TeachingSession::create([
            'semester_id' => $semester->id,
            'school_class_id' => $classData['schoolClass']->id,
            'teaching_assignment_id' => $classData['assignment']->id,
            'room_id' => ($room ?? $classData['defaultRoom'])->id,
            'session_type' => 'cours',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function sessionPayload(
        Semester $semester,
        SchoolClass $schoolClass,
        TeachingAssignment $assignment,
        ?int $roomId,
    ): array {
        return [
            'semester_id' => $semester->id,
            'school_class_id' => $schoolClass->id,
            'teaching_assignment_id' => $assignment->id,
            'room_id' => $roomId,
            'session_type' => 'cours',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ];
    }
}
