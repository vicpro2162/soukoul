<?php

namespace Tests\Feature\Timetable;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Formation;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TeachingAssignment;
use App\Models\TeachingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WeeklyTimetableTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_only_sessions_for_their_enrolled_class_and_year(): void
    {
        $semester = $this->semester('2040-2041', '2040-09-01', '2041-06-30');
        $ownProfessor = $this->professor('Professeur de Gestion');
        $otherProfessor = $this->professor('Professeur d’Informatique');
        $ownClass = $this->classWithAssignment('Gestion', $ownProfessor);
        $otherClass = $this->classWithAssignment('Informatique', $otherProfessor);
        $student = $this->studentWithEnrollment(
            $ownClass,
            $semester->academic_year_id,
            '2040-0001',
        );
        $this->createSession($semester, $ownClass);
        $this->createSession($semester, $otherClass);
        $unrelatedSemester = $this->semester('2041-2042', '2041-09-01', '2042-06-30');

        $this->actingAs($student)
            ->get(route('etudiant.timetable.index', ['semester_id' => $semester->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Etudiant/Timetable/Index')
                ->where('selectedSemesterId', $semester->id)
                ->has('semesters', 1)
                ->has('sessions', 1)
                ->where('sessions.0.classLabel', 'Gestion — Licence 1')
                ->where('sessions.0.subjectName', 'Gestion — Matière')
                ->where('sessions.0.dayOfWeek', 1));

        $this->get(route('etudiant.timetable.index', ['semester_id' => $unrelatedSemester->id]))
            ->assertNotFound();
    }

    public function test_professor_sees_only_sessions_for_their_own_assignments(): void
    {
        $semester = $this->semester('2040-2041', '2040-09-01', '2041-06-30');
        $professor = $this->professor('Professeur A');
        $otherProfessor = $this->professor('Professeur B');
        $ownClass = $this->classWithAssignment('Gestion', $professor);
        $otherClass = $this->classWithAssignment('Informatique', $otherProfessor);
        $this->createSession($semester, $ownClass);
        $this->createSession($semester, $otherClass);

        $this->actingAs($professor)
            ->get(route('professeur.timetable.index', ['semester_id' => $semester->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Professeur/Timetable/Index')
                ->where('selectedSemesterId', $semester->id)
                ->has('semesters', 1)
                ->has('sessions', 1)
                ->where('sessions.0.professorName', 'Professeur A')
                ->where('sessions.0.subjectName', 'Gestion — Matière'));

        $otherSemester = $this->semester('2041-2042', '2041-09-01', '2042-06-30');

        $this->get(route('professeur.timetable.index', ['semester_id' => $otherSemester->id]))
            ->assertNotFound();
    }

    public function test_director_weekly_timetable_uses_the_shared_grid_data(): void
    {
        $role = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::create([
            'name' => 'timetable.manage',
            'guard_name' => 'web',
        ]));
        $director = User::factory()->create();
        $director->assignRole($role);
        $semester = $this->semester('2040-2041', '2040-09-01', '2041-06-30');
        $classData = $this->classWithAssignment(
            'Gestion',
            $this->professor('Professeur A'),
        );
        $this->createSession($semester, $classData);

        $this->actingAs($director)
            ->get(route('timetable.index', ['semester_id' => $semester->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Director/Timetable/Index')
                ->has('sessions', 1)
                ->where('sessions.0.dayOfWeek', 1)
                ->where('sessions.0.dayLabel', 'Lundi'));
    }

    public function test_student_and_professor_routes_reject_users_without_the_required_role(): void
    {
        $this->get(route('etudiant.timetable.index'))
            ->assertRedirect(route('login'));

        $student = User::factory()->create();
        $student->assignRole(Role::create([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]));

        $this->actingAs($student)
            ->get(route('professeur.timetable.index'))
            ->assertForbidden();

        $professor = $this->professor('Professeur A');

        $this->actingAs($professor)
            ->get(route('etudiant.timetable.index'))
            ->assertForbidden();
    }

    private function semester(string $label, string $startDate, string $endDate): Semester
    {
        $academicYear = AcademicYear::create([
            'label' => $label,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return $academicYear->semesters()->create([
            'number' => 1,
            'start_date' => $startDate,
            'end_date' => $endDate,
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
     * @return array{schoolClass: SchoolClass, assignment: TeachingAssignment}
     */
    private function classWithAssignment(string $name, User $professor): array
    {
        $formation = Formation::create([
            'name' => $name,
            'is_published' => true,
        ]);
        $room = Room::create([
            'building' => 'Bloc '.$name,
            'code' => '101',
            'type' => 'salle',
        ]);
        $schoolClass = $formation->classes()->create([
            'level' => 'Licence 1',
            'default_room_id' => $room->id,
            'is_published' => true,
        ]);
        $teachingUnit = $schoolClass->teachingUnits()->create([
            'name' => 'UE '.$name,
            'credits' => 6,
            'semester_number' => 1,
        ]);
        $subject = $teachingUnit->subjects()->create([
            'name' => $name.' — Matière',
            'coefficient' => 2.00,
        ]);

        return [
            'schoolClass' => $schoolClass,
            'assignment' => $subject->teachingAssignment()->create([
                'professor_id' => $professor->id,
            ]),
        ];
    }

    /**
     * @param  array{schoolClass: SchoolClass, assignment: TeachingAssignment}  $classData
     */
    private function createSession(Semester $semester, array $classData): TeachingSession
    {
        return TeachingSession::create([
            'semester_id' => $semester->id,
            'school_class_id' => $classData['schoolClass']->id,
            'teaching_assignment_id' => $classData['assignment']->id,
            'room_id' => $classData['schoolClass']->default_room_id,
            'session_type' => 'cours',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);
    }

    /**
     * @param  array{schoolClass: SchoolClass, assignment: TeachingAssignment}  $classData
     */
    private function studentWithEnrollment(
        array $classData,
        int $academicYearId,
        string $studentNumber,
    ): User {
        $role = Role::firstOrCreate([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);
        $application = AdmissionApplication::create([
            'first_name' => $user->name,
            'last_name' => 'Étudiant',
            'email' => fake()->unique()->safeEmail(),
            'academic_year_id' => $academicYearId,
            'school_class_id' => $classData['schoolClass']->id,
            'status' => AdmissionApplication::STATUS_ENROLLED,
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'admission_application_id' => $application->id,
            'student_number' => $studentNumber,
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $classData['schoolClass']->id,
            'academic_year_id' => $academicYearId,
            'enrolled_at' => now(),
        ]);

        return $user;
    }
}
