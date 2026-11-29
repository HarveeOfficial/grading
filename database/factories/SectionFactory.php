<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Section;
use App\Models\YearLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'year_level_id' => YearLevel::factory(),
            'name' => fake()->unique()->bothify('Section-####'),
        ];
    }
}
