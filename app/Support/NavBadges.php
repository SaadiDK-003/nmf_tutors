<?php

namespace App\Support;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\SupportTicket;
use App\Models\User;

class NavBadges
{
    /**
     * Sidebar counters shared with the layout (Alerts-style).
     *
     * @return array{support: int, teacher_applicants: int, student_applicants: int}
     */
    public function forUser(?User $user): array
    {
        if (! $user instanceof User) {
            return $this->empty();
        }

        return [
            'support' => $this->openSupportCount($user),
            'teacher_applicants' => $user->isAdmin() ? $this->pendingTeacherCount() : 0,
            'student_applicants' => $user->isAdmin() ? $this->pendingStudentCount() : 0,
        ];
    }

    /**
     * @return array{support: int, teacher_applicants: int, student_applicants: int}
     */
    public function empty(): array
    {
        return [
            'support' => 0,
            'teacher_applicants' => 0,
            'student_applicants' => 0,
        ];
    }

    public function openSupportCount(User $user): int
    {
        if (! $user->isAdmin() && ! $user->isTeacher()) {
            return 0;
        }

        $query = SupportTicket::query()->where('status', 'open');

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        return $query->count();
    }

    public function pendingTeacherCount(): int
    {
        return User::query()
            ->where('role', Role::Teacher)
            ->where('registration_status', RegistrationStatus::Pending)
            ->count();
    }

    public function pendingStudentCount(): int
    {
        return User::query()
            ->where('role', Role::Student)
            ->where('registration_status', RegistrationStatus::Pending)
            ->count();
    }
}
