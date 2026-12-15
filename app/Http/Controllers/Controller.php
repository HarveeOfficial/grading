<?php

namespace App\Http\Controllers;

use App\Models\ClassRecord;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    protected function lockGradingRecord(ClassRecord $classRecord): ClassRecord
    {
        $record = ClassRecord::query()->lockForUpdate()->findOrFail($classRecord->id);
        Gate::forUser(auth()->user()->fresh())->authorize('updateGrading', $record);

        return $record;
    }
}
