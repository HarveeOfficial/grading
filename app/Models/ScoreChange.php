<?php

namespace App\Models;

use Database\Factories\ScoreChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScoreChange extends Model
{
    /** @use HasFactory<ScoreChangeFactory> */
    use HasFactory;

    public function score(): BelongsTo
    {
        return $this->belongsTo(StudentScore::class, 'student_score_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['old_value' => 'decimal:6', 'new_value' => 'decimal:6'];
    }
}
