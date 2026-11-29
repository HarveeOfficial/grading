<?php

namespace App\Models;

use Database\Factories\GradingTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingTemplate extends Model
{
    /** @use HasFactory<GradingTemplateFactory> */
    use HasFactory;

    public function classRecord(): BelongsTo
    {
        return $this->belongsTo(ClassRecord::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(GradingPeriod::class);
    }
}
