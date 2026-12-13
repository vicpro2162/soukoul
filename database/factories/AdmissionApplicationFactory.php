<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdmissionApplication>
 */
class AdmissionApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();

        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => $email,
            'academic_year_id' => AcademicYear::factory(),
            'school_class_id' => SchoolClass::factory(),
            'status' => AdmissionApplication::STATUS_SUBMITTED,
            'tracking_code_hash' => hash('sha256', fake()->unique()->uuid()),
            'email_verified_at' => now(),
            'active_email' => $email,
            'submitted_at' => now(),
        ];
    }
}
