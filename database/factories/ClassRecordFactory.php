<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\ClassRecord;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassRecord>
 */
class ClassRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->teacher(),
            'academic_year_id' => AcademicYear::factory(),
            'semester_id' => Semester::factory(),
            'subject_id' => Subject::factory(),
            'section_id' => Section::factory(),
        ];
    }
}
