<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Formation;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_displays_only_the_authenticated_students_information(): void
    {
        $this->createStudent(
            'Autre Etudiant',
            'autre.etudiant@example.test',
            '2025-0001',
            '2025-2026',
            'Formation privee',
            'Niveau 2',
        );
        $student = $this->createStudent(
            'Amina Etudiante',
            'amina.etudiante@example.test',
            '2026-0001',
            '2026-2027',
            'Gestion',
            'Niveau 1',
        );

        $this->actingAs($student)
            ->get(route('etudiant.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Etudiant')
                ->where('student.name', 'Amina Etudiante')
                ->where('student.email', 'amina.etudiante@example.test')
                ->where('student.studentNumber', '2026-0001')
                ->has('student.enrollments', 1)
                ->where('student.enrollments.0.academicYear', '2026-2027')
                ->where('student.enrollments.0.formation', 'Gestion')
                ->where('student.enrollments.0.level', 'Niveau 1'));
    }

    public function test_student_without_a_student_record_sees_a_clear_empty_state(): void
    {
        $role = Role::create([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]);
        $student = User::factory()->create();
        $student->assignRole($role);

        $this->actingAs($student)
            ->get(route('etudiant.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Etudiant')
                ->where('student', null));
    }

    private function createStudent(
        string $name,
        string $email,
        string $studentNumber,
        string $academicYearLabel,
        string $formationName,
        string $level,
    ): User {
        $studentRole = Role::firstOrCreate([
            'name' => 'etudiant',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
        ]);
        $user->assignRole($studentRole);

        $academicYear = AcademicYear::factory()->create([
            'label' => $academicYearLabel,
        ]);
        $formation = Formation::factory()->create([
            'name' => $formationName,
        ]);
        $schoolClass = SchoolClass::factory()->create([
            'formation_id' => $formation->id,
            'level' => $level,
        ]);
        $application = AdmissionApplication::query()->create([
            'first_name' => $name,
            'last_name' => 'Candidat',
            'email' => fake()->unique()->safeEmail(),
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'status' => AdmissionApplication::STATUS_ENROLLED,
        ]);
        $student = Student::query()->create([
            'user_id' => $user->id,
            'admission_application_id' => $application->id,
            'student_number' => $studentNumber,
        ]);
        StudentEnrollment::query()->create([
            'student_id' => $student->id,
            'school_class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'enrolled_at' => now()->startOfDay(),
        ]);

        return $user;
    }
}
