<?php

namespace Tests\Feature;

use App\Models\AdmissionApplication;
use App\Models\User;
use App\Services\Admissions\TrackingCodeService;
use Database\Seeders\AdmissionDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdmissionDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_a_reusable_admission_demo_for_local_verification(): void
    {
        $this->seed(DatabaseSeeder::class);

        $application = AdmissionApplication::query()->firstOrFail();
        $this->assertSame(AdmissionApplication::STATUS_SUBMITTED, $application->status);
        $this->assertNotNull($application->email_verified_at);
        $this->assertSame(
            app(TrackingCodeService::class)->hash(AdmissionDemoSeeder::TRACKING_CODE),
            $application->tracking_code_hash,
        );
        $this->assertDatabaseHas('admission_application_histories', [
            'admission_application_id' => $application->id,
            'to_status' => AdmissionApplication::STATUS_SUBMITTED,
        ]);

        $this->post(route('admissions.track.check'), [
            'code' => AdmissionDemoSeeder::TRACKING_CODE,
        ])->assertRedirect(route('admissions.track.show'));

        $this->get(route('admissions.track.show'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admissions/Track')
                ->where('application.firstName', 'Amina'));

        $secretariat = User::query()->where('email', 'secretariat@esagnde.test')->firstOrFail();
        $this->actingAs($secretariat)
            ->get(route('secretariat.admissions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Secretariat/Admissions/Index')
                ->where('applications.data.0.email', AdmissionDemoSeeder::CANDIDATE_EMAIL));

        $application->update(['status' => AdmissionApplication::STATUS_UNDER_REVIEW]);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('academic_years', 1);
        $this->assertDatabaseCount('formations', 1);
        $this->assertDatabaseCount('classes', 1);
        $this->assertDatabaseCount('teaching_units', 1);
        $this->assertDatabaseCount('subjects', 1);
        $this->assertDatabaseCount('admission_applications', 1);
        $this->assertDatabaseCount('admission_application_histories', 1);
        $this->assertSame(
            AdmissionApplication::STATUS_UNDER_REVIEW,
            $application->fresh()->status,
        );
    }

    public function test_demo_admission_seeder_does_not_create_data_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->app->make(AdmissionDemoSeeder::class)->run();

        $this->assertDatabaseCount('academic_years', 0);
        $this->assertDatabaseCount('formations', 0);
        $this->assertDatabaseCount('classes', 0);
        $this->assertDatabaseCount('teaching_units', 0);
        $this->assertDatabaseCount('subjects', 0);
        $this->assertDatabaseCount('admission_applications', 0);
    }
}
