<?php

namespace App\Policies;

use App\Models\ClassRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ClassRecordPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isTeacher();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ClassRecord $classRecord): Response
    {
        return $user->isAdministrator() || ($user->isTeacher() && $user->id === $classRecord->teacher_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isTeacher();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ClassRecord $classRecord): Response
    {
        return $user->isTeacher() && $user->id === $classRecord->teacher_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ClassRecord $classRecord): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ClassRecord $classRecord): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ClassRecord $classRecord): bool
    {
        return false;
    }
}
