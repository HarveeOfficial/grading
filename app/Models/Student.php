<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['student_number', 'first_name', 'middle_name', 'last_name', 'section_id', 'department_id'])]
class Student extends Authenticatable
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    protected $hidden = ['password'];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function classRecords(): BelongsToMany
    {
        return $this->belongsToMany(ClassRecord::class, 'class_record_students')->withPivot('id')->withTimestamps();
    }

    protected function casts(): array
    {
        return ['must_change_password' => 'boolean', 'department_id' => 'integer'];
    }
}
