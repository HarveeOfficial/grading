<?php

namespace Database\Factories;

use App\Models\ScoreChange;
use App\Models\StudentScore;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScoreChange>
 */
class ScoreChangeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_score_id' => StudentScore::factory(),
            'user_id' => User::factory()->teacher(),
            'old_value' => null,
            'new_value' => 1,
        ];
    }
}
