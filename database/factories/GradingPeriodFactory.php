<?php

namespace Database\Factories;

use App\Models\GradingPeriod;
use App\Models\GradingTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingPeriod>
 */
class GradingPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grading_template_id' => GradingTemplate::factory(),
            'name' => GradingPeriod::MIDTERM,
        ];
    }
}
