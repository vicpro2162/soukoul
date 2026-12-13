<?php

namespace Database\Factories;

use App\Models\Formation;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formation_id' => Formation::factory(),
            'level' => fake()->unique()->numerify('Niveau ##'),
            'is_published' => true,
        ];
    }
}
