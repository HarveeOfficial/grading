<?php

namespace App\Models;

use Database\Factories\GradingPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class GradingPeriod extends Model
{
    /** @use HasFactory<GradingPeriodFactory> */
    use HasFactory;

    public const MIDTERM = 'midterm';

    public const FINAL = 'final';

    public function template(): BelongsTo
    {
        return $this->belongsTo(GradingTemplate::class, 'grading_template_id');
    }

    public function gradingComponents(): HasMany
    {
        return $this->hasMany(GradingComponent::class);
    }
}
