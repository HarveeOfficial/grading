<?php

namespace App\Models;

use Database\Factories\YearLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class YearLevel extends Model
{
    /** @use HasFactory<YearLevelFactory> */
    use HasFactory;

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }
}
