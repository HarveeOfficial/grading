<?php

namespace App\Models;

use Database\Factories\AssessmentActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'maximum', 'allow_negative', 'include_in_raw', 'include_in_maximum'])]
class AssessmentActivity extends Model
{
    /** @use HasFactory<AssessmentActivityFactory> */
    use HasFactory;

    public function component(): BelongsTo
    {
        return $this->belongsTo(GradingComponent::class, 'grading_component_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(StudentScore::class);
    }

    protected function casts(): array
    {
        return [
            'maximum' => 'decimal:6',
            'allow_negative' => 'boolean',
            'include_in_raw' => 'boolean',
            'include_in_maximum' => 'boolean',
        ];
    }
}
