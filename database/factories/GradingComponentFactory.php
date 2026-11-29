<?php

namespace Database\Factories;

use App\Models\GradingComponent;
use App\Models\GradingPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingComponent>
 */
class GradingComponentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grading_period_id' => GradingPeriod::factory(),
            'name' => 'Quizzes',
            'weight' => 30,
        ];
    }
}
