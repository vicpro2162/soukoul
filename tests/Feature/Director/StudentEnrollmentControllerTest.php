<?php

namespace Tests\Feature\Director;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Formation;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentEnrollmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_director_can_reenroll_a_student_in_a_new_academic_year(): void
    {
        $this->actingAs($this->academicDirector());
        $student = $this->studentWithInitialEnrollment();
        $academicYear = AcademicYear::factory()->create([
            'label' => '2040-2041',
            'start_date' => '2040-09-01',
            'end_date' => '2041-06-30',
        ]);

        $this->post(route('academic-structure.enrollments.store'), [
            'student_id' => $student->id,
            'school_class_id' => $student->application->school_class_id,
            'academic_year_id' => $academicYear->id,
        ])->assertRedirect(route('academic-structure.index'));

        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $student->application->school_class_id,
            'academic_year_id' => $academicYear->id,
        ]);

        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $academicYear->id)
            ->firstOrFail();
        $this->assertNotNull($enrollment->enrolled_at);

        $this->get(route('academic-structure.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/StructurePedagogique')
                ->has('students', 1)
                ->has('enrollments', 2)
                ->where('enrollments.0.academic_year', '2040-2041')
                ->where('enrollments.0.student_number', $student->student_number));
    }

    public function test_director_cannot_enroll_a_student_twice_for_the_same_academic_year(): void
    {
        $this->actingAs($this->academicDirector());
        $student = $this->studentWithInitialEnrollment();

        $this->from(route('academic-structure.index'))
            ->post(route('academic-structure.enrollments.store'), [
                'student_id' => $student->id,
                'school_class_id' => $student->application->school_class_id,
                'academic_year_id' => $student->application->academic_year_id,
            ])
            ->assertSessionHasErrors('student_id');

        $this->assertDatabaseCount('student_enrollments', 1);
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

    private function studentWithInitialEnrollment(): Student
    {
        $academicYear = AcademicYear::factory()->create();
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
        $application = AdmissionApplication::create([
            'first_name' => 'Amina',
            'last_name' => 'Etudiante',
            'email' => 'amina.etudiante@example.test',
            'academic_year_id' => $academicYear->id,
            'school_class_id' => $schoolClass->id,
            'status' => AdmissionApplication::STATUS_ENROLLED,
        ]);
        $user = User::factory()->create([
            'name' => 'Amina Etudiante',
            'email' => 'amina.etudiante@example.test',
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'admission_application_id' => $application->id,
            'student_number' => '2026-0001',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $application->school_class_id,
            'academic_year_id' => $application->academic_year_id,
            'enrolled_at' => now()->subYear(),
        ]);

        return $student->load('application');
    }
}
