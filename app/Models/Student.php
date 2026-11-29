<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['student_number', 'first_name', 'middle_name', 'last_name', 'section_id'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function classRecords(): BelongsToMany
    {
        return $this->belongsToMany(ClassRecord::class, 'class_record_students')->withTimestamps();
    }
}
