<?php

namespace App\Models;

use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'course_id', 'year_level_id'])]
class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use HasFactory;

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function yearLevel(): BelongsTo
    {
        return $this->belongsTo(YearLevel::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function label(): string
    {
        return $this->course->code.' - '.$this->yearLevel->name.' - '.$this->name;
    }

    /** @return Collection<int, static> */
    public static function orderedForSelection(): Collection
    {
        return static::with(['course', 'yearLevel'])->get()
            ->sort(fn (Section $first, Section $second): int => strnatcasecmp($first->course->code, $second->course->code)
                ?: strnatcasecmp($first->yearLevel->name, $second->yearLevel->name)
                ?: strnatcasecmp($first->name, $second->name)
            )
            ->values();
    }
}
