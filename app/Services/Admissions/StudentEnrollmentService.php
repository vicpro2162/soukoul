<?php

namespace App\Services\Admissions;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class StudentEnrollmentService
{
    /**
     * @return array{student: Student, temporaryPassword: string}
     */
    public function convert(AdmissionApplication $application, User $actor): array
    {
        return DB::transaction(function () use ($application, $actor): array {
            $year = AcademicYear::query()
                ->lockForUpdate()
                ->findOrFail($application->academic_year_id);
            $current = AdmissionApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($current->status !== AdmissionApplication::STATUS_ACCEPTED || $current->student()->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'Seul un dossier accepté non encore inscrit peut être converti.',
                ]);
            }

            if (User::query()->where('email', $current->email)->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'Un compte utilise déjà cette adresse e-mail. Faites vérifier ce conflit avant la conversion.',
                ]);
            }

            if (! Role::query()->where('name', 'etudiant')->where('guard_name', 'web')->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'Le rôle étudiant n’est pas initialisé. Contactez l’administrateur.',
                ]);
            }

            $sequence = $year->student_number_sequence + 1;

            if ($sequence > 9999) {
                throw ValidationException::withMessages([
                    'application' => 'Le compteur annuel de matricules a atteint sa limite.',
                ]);
            }

            $year->student_number_sequence = $sequence;
            $year->save();

            // Le verrou sur l’année garantit un matricule unique même lors de conversions simultanées.
            $studentNumber = sprintf('%s-%04d', $year->start_date->format('Y'), $sequence);
            $temporaryPassword = Str::password(24);
            $issuedAt = now();

            $user = User::create([
                'name' => trim($current->first_name.' '.$current->last_name),
                'email' => $current->email,
                'password' => $temporaryPassword,
            ]);
            $user->forceFill([
                'email_verified_at' => $current->email_verified_at,
                'must_change_credentials' => true,
                'temporary_credentials_expires_at' => $issuedAt->copy()->addHours(24),
            ])->save();
            $user->assignRole('etudiant');

            $student = Student::create([
                'user_id' => $user->id,
                'admission_application_id' => $current->id,
                'student_number' => $studentNumber,
            ]);

            StudentEnrollment::create([
                'student_id' => $student->id,
                'school_class_id' => $current->school_class_id,
                'academic_year_id' => $current->academic_year_id,
                'enrolled_at' => $issuedAt,
            ]);

            $current->forceFill([
                'status' => AdmissionApplication::STATUS_ENROLLED,
                'processed_by' => $actor->id,
            ])->save();

            $current->history()->create([
                'from_status' => AdmissionApplication::STATUS_ACCEPTED,
                'to_status' => AdmissionApplication::STATUS_ENROLLED,
                'changed_by_user_id' => $actor->id,
                'created_at' => $issuedAt,
            ]);

            return [
                'student' => $student->load('user'),
                'temporaryPassword' => $temporaryPassword,
            ];
        });
    }

    public function issueReplacementPassword(Student $student): string
    {
        return DB::transaction(function () use ($student): string {
            $user = User::query()->lockForUpdate()->findOrFail($student->user_id);

            if (! $user->must_change_credentials) {
                throw ValidationException::withMessages([
                    'student' => 'Les identifiants de première connexion ont déjà été remplacés.',
                ]);
            }

            $temporaryPassword = Str::password(24);

            $user->forceFill([
                'password' => $temporaryPassword,
                'temporary_credentials_expires_at' => now()->addHours(24),
            ])->save();

            $student->forceFill(['credentials_sent_at' => null])->save();

            return $temporaryPassword;
        });
    }
}
