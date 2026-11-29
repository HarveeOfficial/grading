<?php

namespace Database\Factories;

use App\Models\ClassRecord;
use App\Models\GradingTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingTemplate>
 */
class GradingTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_record_id' => ClassRecord::factory(),
        ];
    }
}
