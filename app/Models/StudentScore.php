<?php

namespace App\Models;

use Database\Factories\StudentScoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentScore extends Model
{
    /** @use HasFactory<StudentScoreFactory> */
    use HasFactory;

    public function activity(): BelongsTo
    {
        return $this->belongsTo(AssessmentActivity::class, 'assessment_activity_id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ScoreChange::class);
    }

    protected function casts(): array
    {
        return ['value' => 'decimal:6'];
    }
}
