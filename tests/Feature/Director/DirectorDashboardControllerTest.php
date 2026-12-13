<?php

namespace Tests\Feature\Director;

use App\Models\AcademicYear;
use App\Models\AccessGroup;
use App\Models\AdmissionApplication;
use App\Models\Formation;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DirectorDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_enrollments_for_selected_year_and_reports_academic_structure_metrics(): void
    {
        $director = $this->academicDirector();
        $selectedYear = AcademicYear::factory()->create(['label' => '2026-2027']);
        $otherYear = AcademicYear::factory()->create(['label' => '2025-2026']);
        $formation = Formation::create(['name' => 'Gestion', 'is_published' => true]);
        $otherFormation = Formation::create(['name' => 'Informatique', 'is_published' => true]);
        $firstClass = $this->schoolClass($formation, 'Licence 1', 'A');
        $secondClass = $this->schoolClass($formation, 'Licence 2', 'A');
        $this->schoolClass($otherFormation, 'Licence 1', 'B');

        $this->enrollStudent($selectedYear, $firstClass, '2026-0001');
        $this->enrollStudent($selectedYear, $firstClass, '2026-0002');
        $this->enrollStudent($otherYear, $secondClass, '2025-0001');

        $professorRole = Role::create([
            'name' => 'professeur',
            'guard_name' => 'web',
        ]);
        $directProfessor = User::factory()->create();
        $directProfessor->assignRole($professorRole);
        $group = AccessGroup::create(['name' => 'Équipe enseignante']);
        $group->roles()->attach($professorRole);
        $groupProfessor = User::factory()->create();
        $groupProfessor->groups()->attach($group);
        $inactiveProfessor = User::factory()->create(['is_active' => false]);
        $inactiveProfessor->assignRole($professorRole);
        User::factory()->create();

        $firstSubject = $firstClass->teachingUnits()->create([
            'name' => 'Mathématiques',
            'credits' => 6,
            'semester_number' => 1,
        ])->subjects()->create([
            'name' => 'Algèbre',
            'coefficient' => 2.00,
        ]);
        $firstClass->teachingUnits()->create([
            'name' => 'Informatique',
            'credits' => 6,
            'semester_number' => 1,
        ])->subjects()->create([
            'name' => 'Algorithmique',
            'coefficient' => 2.00,
        ]);
        $firstSubject->teachingAssignment()->create([
            'professor_id' => $directProfessor->id,
        ]);

        $this->actingAs($director)
            ->get(route('directeur.dashboard', ['academic_year_id' => $selectedYear->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Directeur')
                ->where('selectedAcademicYearId', $selectedYear->id)
                ->where('metrics.enrolledStudents', 2)
                ->where('metrics.formationCount', 2)
                ->where('metrics.classCount', 3)
                ->where('metrics.activeProfessorCount', 2)
                ->where('metrics.subjectCount', 2)
                ->where('metrics.assignedSubjectCount', 1)
                ->where('metrics.unassignedSubjectCount', 1)
                ->has('classDistribution', 3)
                ->where('classDistribution.0.formationName', 'Gestion')
                ->where('classDistribution.0.level', 'Licence 1')
                ->where('classDistribution.0.enrolledStudents', 2)
                ->where('classDistribution.1.enrolledStudents', 0)
                ->where('classDistribution.2.enrolledStudents', 0));
    }

    public function test_dashboard_without_year_selection_prompts_for_a_year_and_has_no_class_distribution(): void
    {
        $director = $this->academicDirector();
        AcademicYear::factory()->create(['label' => '2026-2027']);

        $this->actingAs($director)
            ->get(route('directeur.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Directeur')
                ->where('selectedAcademicYearId', null)
                ->where('metrics.enrolledStudents', null)
                ->has('academicYears', 1)
                ->has('classDistribution', 0));
    }

    public function test_dashboard_rejects_an_unknown_academic_year(): void
    {
        $this->actingAs($this->academicDirector())
            ->get(route('directeur.dashboard', ['academic_year_id' => 999]))
            ->assertSessionHasErrors('academic_year_id');
    }

    public function test_director_dashboard_is_limited_to_academic_directors(): void
    {
        $this->get(route('directeur.dashboard'))
            ->assertRedirect(route('login'));

        $studentRole = Role::create([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]);
        $student = User::factory()->create();
        $student->assignRole($studentRole);

        $this->actingAs($student)
            ->get(route('directeur.dashboard'))
            ->assertForbidden();
    }

    private function academicDirector(): User
    {
        $role = Role::create([
            'name' => 'directeur-academique',
            'guard_name' => 'web',
        ]);
        $director = User::factory()->create();
        $director->assignRole($role);

        return $director;
    }

    private function schoolClass(Formation $formation, string $level, string $building): SchoolClass
    {
        $room = Room::create([
            'building' => 'Bloc '.$building.' '.$level,
            'code' => '101',
            'type' => 'salle',
        ]);

        return $formation->classes()->create([
            'level' => $level,
            'default_room_id' => $room->id,
            'is_published' => true,
        ]);
    }

    private function enrollStudent(AcademicYear $year, SchoolClass $schoolClass, string $studentNumber): void
    {
        $application = AdmissionApplication::query()->create([
            'first_name' => 'Demo',
            'last_name' => 'Étudiant',
            'email' => fake()->unique()->safeEmail(),
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'status' => AdmissionApplication::STATUS_ENROLLED,
        ]);
        $student = Student::create([
            'user_id' => User::factory()->create()->id,
            'admission_application_id' => $application->id,
            'student_number' => $studentNumber,
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'enrolled_at' => now(),
        ]);
    }
}
