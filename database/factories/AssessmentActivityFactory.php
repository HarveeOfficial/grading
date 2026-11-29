<?php

namespace Database\Factories;

use App\Models\AssessmentActivity;
use App\Models\GradingComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentActivity>
 */
class AssessmentActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grading_component_id' => GradingComponent::factory(),
            'name' => 'Quiz 1',
            'maximum' => 20,
            'allow_negative' => false,
            'include_in_raw' => true,
            'include_in_maximum' => true,
        ];
    }
}
