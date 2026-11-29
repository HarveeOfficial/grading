<?php

namespace App\Models;

use Database\Factories\ClassRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['academic_year_id', 'semester_id', 'subject_id', 'section_id'])]
class ClassRecord extends Model
{
    /** @use HasFactory<ClassRecordFactory> */
    use HasFactory;

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'class_record_students')->withTrashed()->withPivot('id')->withTimestamps();
    }

    public function gradingTemplate(): HasOne
    {
        return $this->hasOne(GradingTemplate::class);
    }

    public function gradingPeriods(): HasManyThrough
    {
        return $this->hasManyThrough(GradingPeriod::class, GradingTemplate::class);
    }
}
