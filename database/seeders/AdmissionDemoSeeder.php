<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionApplicationHistory;
use App\Models\Formation;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingUnit;
use App\Services\Admissions\TrackingCodeService;
use Illuminate\Database\Seeder;

class AdmissionDemoSeeder extends Seeder
{
    public const CANDIDATE_EMAIL = 'candidat.demo@esagnde.test';

    public const TRACKING_CODE = 'ESAG2626';

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $academicYear = AcademicYear::query()->firstOrCreate(
            ['label' => '2026-2027'],
            [
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
            ],
        );

        $formation = Formation::query()->firstOrCreate(
            ['name' => 'Formation de demonstration (test)'],
            ['is_published' => true],
        );

        $room = Room::query()->firstOrCreate(
            ['building' => 'Bâtiment A', 'code' => '101'],
            ['type' => 'salle'],
        );

        $schoolClass = SchoolClass::query()->firstOrCreate(
            [
                'formation_id' => $formation->id,
                'level' => 'Niveau test',
            ],
            [
                'default_room_id' => $room->id,
                'is_published' => true,
            ],
        );

        if (! $schoolClass->default_room_id) {
            $schoolClass->update(['default_room_id' => $room->id]);
        }

        $teachingUnit = TeachingUnit::query()->firstOrCreate(
            [
                'school_class_id' => $schoolClass->id,
                'name' => 'UE de démonstration (test)',
            ],
            [
                'credits' => 6,
                'semester_number' => 1,
            ],
        );

        Subject::query()->firstOrCreate(
            [
                'teaching_unit_id' => $teachingUnit->id,
                'name' => 'Matière de démonstration (test)',
            ],
            ['coefficient' => 1.00],
        );

        $application = AdmissionApplication::query()->firstOrCreate(
            [
                'academic_year_id' => $academicYear->id,
                'active_email' => self::CANDIDATE_EMAIL,
            ],
            [
                'first_name' => 'Amina',
                'last_name' => 'Demo',
                'email' => self::CANDIDATE_EMAIL,
                'school_class_id' => $schoolClass->id,
                'status' => AdmissionApplication::STATUS_SUBMITTED,
                'tracking_code_hash' => app(TrackingCodeService::class)->hash(self::TRACKING_CODE),
                'email_verified_at' => now(),
                'submitted_at' => now(),
            ],
        );

        if ($application->wasRecentlyCreated) {
            AdmissionApplicationHistory::query()->create([
                'admission_application_id' => $application->id,
                'from_status' => null,
                'to_status' => AdmissionApplication::STATUS_SUBMITTED,
                'public_message' => 'Dossier de demonstration soumis apres verification de l’adresse e-mail.',
                'changed_by_user_id' => null,
                'created_at' => $application->submitted_at,
            ]);
        }
    }
}
