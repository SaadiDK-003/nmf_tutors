<?php

namespace App\Support;

use App\Models\ClassSession;
use App\Models\SessionAttendance;

class StudentSessionMissed
{
    /**
     * A class counts as missed for a student when it has ended and they were marked
     * absent, or no present/late/excused mark exists yet.
     */
    public static function isMissed(ClassSession $session, ?SessionAttendance $attendance = null): bool
    {
        if ($session->status === 'cancelled' || ! $session->ends_at || $session->ends_at->isFuture()) {
            return false;
        }

        $status = $attendance?->status;

        if (in_array($status, ['present', 'late', 'excused'], true)) {
            return false;
        }

        return $status === 'absent' || $status === null;
    }

    /**
     * Alerts only treat a class as "Missed" when attendance was explicitly marked absent.
     * Unmarked / attended (present, late, excused) classes must not appear as missed alerts.
     */
    public static function isAlertMissed(ClassSession $session, ?SessionAttendance $attendance = null): bool
    {
        if ($session->status === 'cancelled' || ! $session->ends_at || $session->ends_at->isFuture()) {
            return false;
        }

        return $attendance?->status === 'absent';
    }
}
