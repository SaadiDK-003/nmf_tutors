<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\User;

class ClassTimetableLink
{
    /**
     * Portal timetable path with day + session so the calendar can open that popup.
     */
    public static function pathFor(User $user, ClassSession $session): string
    {
        $base = match (true) {
            $user->isTeacher() => '/teacher/sessions',
            $user->isAdmin() => '/admin/sessions',
            default => '/student/schedule',
        };

        $day = $session->starts_at
            ?->timezone(config('app.timezone'))
            ->format('Y-m-d');

        $query = http_build_query(array_filter([
            'day' => $day,
            'session' => $session->id,
        ], fn ($value) => $value !== null && $value !== ''));

        return $query === '' ? $base : $base.'?'.$query;
    }

    public static function urlFor(User $user, ClassSession $session): string
    {
        return url(self::pathFor($user, $session));
    }
}
