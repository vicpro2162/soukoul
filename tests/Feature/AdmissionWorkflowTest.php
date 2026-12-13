<?php

namespace Tests\Feature;

use App\Mail\AdmissionStatusUpdated;
use App\Mail\AdmissionTrackingCode;
use App\Mail\StudentTemporaryCredentials;
use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Formation;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\Admissions\StudentEnrollmentService;
use App\Services\Admissions\TrackingCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdmissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_pre_registration_can_only_be_tracked_after_email_verification(): void
    {
        Mail::fake();
        [$year, $schoolClass] = $this->publishedAdmissionTarget();

        $this->post(route('admissions.store'), $this->applicationInput($year, $schoolClass))
            ->assertRedirect(route('admissions.create'))
            ->assertSessionHas(
                'status',
                'Votre demande est prise en compte. Si un message peut être envoyé, vous le recevrez par e-mail. Pour toute question, contactez le secrétariat.',
            );

        $application = AdmissionApplication::query()->firstOrFail();
        $this->assertSame(AdmissionApplication::STATUS_PENDING_VERIFICATION, $application->status);
        $this->assertDatabaseMissing('admission_application_histories', [
            'admission_application_id' => $application->id,
        ]);

        $code = null;
        $verificationUrl = null;
        Mail::assertSent(AdmissionTrackingCode::class, function (AdmissionTrackingCode $mail) use (&$code, &$verificationUrl): bool {
            $code = $mail->code;
            $verificationUrl = $mail->verificationUrl;

            return $mail->firstName === 'Amina' && $mail->verificationUrl !== null;
        });

        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $code);
        $this->assertNotNull($verificationUrl);

        $this->post(route('admissions.track.check'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->get($verificationUrl)
            ->assertRedirect(route('admissions.track.show'));

        $application->refresh();
        $this->assertSame(AdmissionApplication::STATUS_SUBMITTED, $application->status);
        $this->assertSame('amina@example.test', $application->active_email);
        $this->assertSame(app(TrackingCodeService::class)->hash($code), $application->tracking_code_hash);
        $this->assertDatabaseHas('admission_application_histories', [
            'admission_application_id' => $application->id,
            'from_status' => null,
            'to_status' => AdmissionApplication::STATUS_SUBMITTED,
        ]);

        $this->get(route('admissions.track.show'))
            ->assertInertia(fn ($page) => $page
                ->component('Admissions/Track')
                ->where('application.status', 'Soumis'));
    }

    public function test_admission_permissions_control_review_and_transitions_are_enforced(): void
    {
        Mail::fake();
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $application = $this->submittedApplication($year, $schoolClass);

        $this->get(route('secretariat.admissions.index'))
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('secretariat.admissions.index'))
            ->assertForbidden();

        $secretariat = $this->userWithRole('secretariat');
        $this->actingAs($secretariat)
            ->get(route('secretariat.admissions.index'))
            ->assertOk();

        $this->put(route('secretariat.admissions.status.update', $application), [
            'status' => AdmissionApplication::STATUS_ACCEPTED,
            'public_message' => null,
        ])->assertSessionHasErrors('status');

        $this->assertSame(
            AdmissionApplication::STATUS_SUBMITTED,
            $application->fresh()->status,
        );

        $this->put(route('secretariat.admissions.status.update', $application), [
            'status' => AdmissionApplication::STATUS_UNDER_REVIEW,
            'public_message' => null,
        ])->assertRedirect(route('secretariat.admissions.show', $application));

        $this->assertSame(
            AdmissionApplication::STATUS_UNDER_REVIEW,
            $application->fresh()->status,
        );
        Mail::assertSent(
            AdmissionStatusUpdated::class,
            fn (AdmissionStatusUpdated $mail): bool => str_contains($mail->render(), 'En examen'),
        );
    }

    public function test_a_custom_role_with_admission_view_permission_can_access_the_dossier_list(): void
    {
        $role = Role::create([
            'name' => 'responsable-admissions',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::create([
            'name' => 'admissions.view',
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('secretariat.admissions.index'))
            ->assertOk();
    }

    public function test_missing_documents_require_a_candidate_upload_and_secretariat_action(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $application = $this->submittedApplication($year, $schoolClass);
        $secretariat = $this->userWithRole('secretariat');

        $this->actingAs($secretariat)
            ->put(route('secretariat.admissions.status.update', $application), [
                'status' => AdmissionApplication::STATUS_UNDER_REVIEW,
                'public_message' => null,
            ]);
        $this->put(route('secretariat.admissions.status.update', $application), [
            'status' => AdmissionApplication::STATUS_NEEDS_INFORMATION,
            'public_message' => 'Merci de joindre votre pièce d’identité.',
        ])->assertRedirect(route('secretariat.admissions.show', $application));
        Mail::assertSent(
            AdmissionStatusUpdated::class,
            fn (AdmissionStatusUpdated $mail): bool => str_contains(
                $mail->render(),
                'Merci de joindre votre pièce',
            ),
        );

        $this->actingAsGuest();
        $this->post(route('admissions.track.check'), ['code' => 'ABCD2345'])
            ->assertRedirect(route('admissions.track.show'));

        $this->post(route('admissions.track.attachments.store'), [
            'attachments' => [
                ['type' => 'identity', 'file' => UploadedFile::fake()->create('piece.pdf', 20, 'application/pdf')],
            ],
        ])->assertRedirect(route('admissions.track.show'));

        $this->assertSame(
            AdmissionApplication::STATUS_NEEDS_INFORMATION,
            $application->fresh()->status,
        );
        $attachment = $application->attachments()->firstOrFail();
        $this->assertTrue($attachment->is_requested_response);
        Storage::disk('local')->assertExists($attachment->path);

        $downloadUrl = route('secretariat.admissions.attachments.download', [
            'admissionApplication' => $application->id,
            'attachment' => $attachment->id,
        ]);
        $this->get($downloadUrl)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get($downloadUrl)
            ->assertForbidden();
        $this->actingAs($secretariat)->get($downloadUrl)->assertOk();

        $this->actingAs($secretariat)
            ->put(route('secretariat.admissions.status.update', $application), [
                'status' => AdmissionApplication::STATUS_UNDER_REVIEW,
                'public_message' => null,
            ])->assertRedirect(route('secretariat.admissions.show', $application));

        $this->assertSame(
            AdmissionApplication::STATUS_UNDER_REVIEW,
            $application->fresh()->status,
        );
    }

    public function test_accepted_application_creates_student_enrollment_and_forces_first_login_changes(): void
    {
        Mail::fake();
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $application = $this->submittedApplication($year, $schoolClass, [
            'status' => AdmissionApplication::STATUS_ACCEPTED,
            'decided_at' => now(),
            'tracking_expires_at' => now()->addMonths(12),
        ]);
        $secretariat = $this->userWithRole('secretariat');
        Role::findOrCreate('etudiant', 'web');

        $this->actingAs($secretariat)
            ->post(route('secretariat.admissions.enrollment.store', $application))
            ->assertRedirect(route('secretariat.admissions.show', $application));

        $student = Student::query()->where('admission_application_id', $application->id)->firstOrFail();
        $this->assertSame('2026-0001', $student->student_number);
        $this->assertSame(AdmissionApplication::STATUS_ENROLLED, $application->fresh()->status);
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
        ]);

        $temporaryPassword = null;
        Mail::assertSent(StudentTemporaryCredentials::class, function (StudentTemporaryCredentials $mail) use (&$temporaryPassword, $student): bool {
            $temporaryPassword = $mail->temporaryPassword;

            return $mail->studentNumber === $student->student_number;
        });

        $this->assertNotNull($temporaryPassword);
        $this->assertTrue($student->user->must_change_credentials);

        $this->actingAsGuest();
        $this->post(route('login'), [
            'login' => $student->student_number,
            'password' => $temporaryPassword,
        ])->assertRedirect(route('student.first-login.edit'));
        $this->get(route('etudiant.dashboard'))
            ->assertRedirect(route('student.first-login.edit'));
        $this->get(route('student.first-login.edit'))
            ->assertInertia(fn ($page) => $page
                ->component('Etudiant/FirstLogin')
                ->where('email', $application->email));

        $this->put(route('student.first-login.update'), [
            'email' => $application->email,
            'password' => 'New-Student-Password-123!',
            'password_confirmation' => 'New-Student-Password-123!',
        ])->assertRedirect(route('etudiant.dashboard'));

        $student->user->refresh();
        $this->assertFalse($student->user->must_change_credentials);
        $this->assertNull($student->user->temporary_credentials_expires_at);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'login' => $student->student_number,
            'password' => 'New-Student-Password-123!',
        ])->assertSessionHasErrors('login');

        $this->post(route('login'), [
            'login' => $application->email,
            'password' => 'New-Student-Password-123!',
        ])->assertRedirect('/etudiant/dashboard');
    }

    public function test_rejected_application_releases_the_active_application_slot(): void
    {
        Mail::fake();
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $this->submittedApplication($year, $schoolClass, [
            'status' => AdmissionApplication::STATUS_REJECTED,
            'active_email' => null,
            'decided_at' => now(),
            'tracking_expires_at' => now()->addMonths(12),
        ]);

        $this->post(route('admissions.store'), $this->applicationInput($year, $schoolClass))
            ->assertRedirect(route('admissions.create'));

        $this->assertSame(2, AdmissionApplication::query()->count());
        $this->assertDatabaseHas('admission_applications', [
            'email' => 'amina@example.test',
            'academic_year_id' => $year->id,
            'status' => AdmissionApplication::STATUS_PENDING_VERIFICATION,
        ]);
    }

    public function test_public_submission_response_does_not_disclose_existing_applications(): void
    {
        Mail::fake();
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $this->submittedApplication($year, $schoolClass, [
            'status' => AdmissionApplication::STATUS_ACCEPTED,
            'decided_at' => now()->subMonths(12),
            'tracking_expires_at' => now()->subSecond(),
        ]);
        $genericResponse = 'Votre demande est prise en compte. Si un message peut être envoyé, vous le recevrez par e-mail. Pour toute question, contactez le secrétariat.';

        $this->post(route('admissions.store'), $this->applicationInput($year, $schoolClass))
            ->assertRedirect(route('admissions.create'))
            ->assertSessionHas('status', $genericResponse);

        $this->post(route('admissions.store'), $this->applicationInput($year, $schoolClass, 'binta@example.test'))
            ->assertRedirect(route('admissions.create'))
            ->assertSessionHas('status', $genericResponse);

        $this->assertSame(2, AdmissionApplication::query()->count());
    }

    public function test_invalid_attachment_type_is_rejected_before_private_storage(): void
    {
        Mail::fake();
        Storage::fake('local');
        [$year, $schoolClass] = $this->publishedAdmissionTarget();

        $this->from(route('admissions.create'))
            ->post(route('admissions.store'), [
                ...$this->applicationInput($year, $schoolClass),
                'attachments' => [
                    ['type' => 'identity', 'file' => UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload')],
                ],
            ])
            ->assertSessionHasErrors('attachments.0.file');

        $this->assertSame(0, AdmissionApplication::query()->count());
    }

    public function test_tracking_code_stops_working_after_the_final_decision_retention_period(): void
    {
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $this->submittedApplication($year, $schoolClass, [
            'status' => AdmissionApplication::STATUS_REJECTED,
            'active_email' => null,
            'decided_at' => now()->subMonths(12)->subSecond(),
            'tracking_expires_at' => now()->subSecond(),
        ]);

        $this->post(route('admissions.track.check'), ['code' => 'ABCD2345'])
            ->assertSessionHasErrors('code');
    }

    public function test_expired_temporary_student_password_cannot_be_used_to_sign_in(): void
    {
        [$year, $schoolClass] = $this->publishedAdmissionTarget();
        $application = $this->submittedApplication($year, $schoolClass, [
            'status' => AdmissionApplication::STATUS_ACCEPTED,
            'decided_at' => now(),
            'tracking_expires_at' => now()->addMonths(12),
        ]);
        Role::findOrCreate('etudiant', 'web');
        $converted = app(StudentEnrollmentService::class)->convert(
            $application,
            $this->userWithRole('secretariat'),
        );
        $student = $converted['student'];
        $student->user->forceFill([
            'temporary_credentials_expires_at' => now()->subSecond(),
        ])->save();

        $this->actingAsGuest()
            ->post(route('login'), [
                'login' => $student->student_number,
                'password' => $converted['temporaryPassword'],
            ])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    private function publishedAdmissionTarget(): array
    {
        $year = AcademicYear::factory()->create([
            'label' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
        ]);
        $formation = Formation::factory()->create();
        $schoolClass = SchoolClass::factory()
            ->for($formation, 'formation')
            ->create(['level' => 'Licence 1']);

        return [$year, $schoolClass];
    }

    private function applicationInput(
        AcademicYear $year,
        SchoolClass $schoolClass,
        string $email = 'amina@example.test',
    ): array {
        return [
            'first_name' => 'Amina',
            'last_name' => 'Diallo',
            'email' => $email,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
        ];
    }

    private function submittedApplication(
        AcademicYear $year,
        SchoolClass $schoolClass,
        array $overrides = [],
    ): AdmissionApplication {
        $email = $overrides['email'] ?? 'amina@example.test';
        $code = 'ABCD2345';

        return AdmissionApplication::create([
            'first_name' => 'Amina',
            'last_name' => 'Diallo',
            'email' => $email,
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'tracking_code_hash' => app(TrackingCodeService::class)->hash($code),
            'email_verified_at' => now(),
            'active_email' => $email,
            'submitted_at' => now(),
            ...$overrides,
        ]);
    }

    private function userWithRole(string $role): User
    {
        $roleModel = Role::findOrCreate($role, 'web');
        $roleModel->givePermissionTo(
            Permission::firstOrCreate([
                'name' => 'admissions.view',
                'guard_name' => 'web',
            ]),
            Permission::firstOrCreate([
                'name' => 'admissions.review',
                'guard_name' => 'web',
            ]),
            Permission::firstOrCreate([
                'name' => 'admissions.enroll',
                'guard_name' => 'web',
            ]),
        );

        $user = User::factory()->create();
        $user->assignRole($roleModel);

        return $user;
    }
}
