<?php

namespace App\Models;

use Database\Factories\GradingComponentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'weight'])]
class GradingComponent extends Model
{
    /** @use HasFactory<GradingComponentFactory> */
    use HasFactory;

    public function period(): BelongsTo
    {
        return $this->belongsTo(GradingPeriod::class, 'grading_period_id');
    }

    public function assessmentActivities(): HasMany
    {
        return $this->hasMany(AssessmentActivity::class);
    }
}
