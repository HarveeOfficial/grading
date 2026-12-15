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
        return $user->isAdministrator() || $user->isDepartmentAdmin() || $user->isTeacher();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ClassRecord $classRecord): Response
    {
        return $user->isAdministrator()
            || ($user->isDepartmentAdmin() && $user->department_id === $classRecord->department_id && $user->department_id === $classRecord->teacher->department_id)
            || ($user->isTeacher() && $user->id === $classRecord->teacher_id && $user->department_id === $classRecord->department_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isTeacher() || $user->isDepartmentAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ClassRecord $classRecord): Response
    {
        return ($user->isDepartmentAdmin() && $user->department_id === $classRecord->department_id && $user->department_id === $classRecord->teacher->department_id)
            || ($user->isTeacher() && $user->id === $classRecord->teacher_id && $user->department_id === $classRecord->department_id)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function updateGrading(User $user, ClassRecord $classRecord): Response
    {
        $response = $this->update($user, $classRecord);
        if ($response->denied()) {
            return $response;
        }

        return $classRecord->hasStudentsOutsideDepartment()
            ? Response::deny('Grading configuration is locked while students from another department remain enrolled.')
            : Response::allow();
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
