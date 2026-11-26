<?php

namespace App\Policies;

use App\Models\ClassSession;
use App\Models\User;

class ClassSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher() || $user->isStudent();
    }

    public function view(User $user, ClassSession $classSession): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $classSession->teacher_id === $user->id;
        }

        if ($user->isStudent()) {
            return $user->enrolledCourses()->whereKey($classSession->course_id)->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Teachers may update lesson notes / completion only (enforced in FormRequest).
     * Admins may reschedule times and Meet links.
     */
    public function update(User $user, ClassSession $classSession): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && $classSession->teacher_id === $user->id;
    }

    public function reschedule(User $user, ClassSession $classSession): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, ClassSession $classSession): bool
    {
        return $this->update($user, $classSession);
    }
}
