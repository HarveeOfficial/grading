<?php

namespace Database\Factories;

use App\Models\AssessmentActivity;
use App\Models\Student;
use App\Models\StudentScore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentScore>
 */
class StudentScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assessment_activity_id' => AssessmentActivity::factory(),
            'class_record_student_id' => function (array $attributes): int {
                $activity = AssessmentActivity::findOrFail($attributes['assessment_activity_id']);
                $record = $activity->component->period->template->classRecord;
                $student = Student::factory()->create(['section_id' => $record->section_id]);
                $record->students()->attach($student);

                return (int) $record->students()->whereKey($student->id)->firstOrFail()->pivot->id;
            },
            'value' => 1,
        ];
    }
}
