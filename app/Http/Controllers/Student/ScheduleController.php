<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\MakeupRequest;
use App\Models\SessionAttendance;
use App\Services\MeetJoinGate;
use App\Support\StudentSessionMissed;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function __invoke(Request $request, MeetJoinGate $gate): Response
    {
        $this->authorize('viewAny', ClassSession::class);

        $user = $request->user();
        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $sessions = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->whereIn('course_id', $courseIds)
            ->where('status', '!=', 'cancelled')
            ->orderBy('starts_at')
            ->get();

        $attendances = SessionAttendance::query()
            ->where('student_id', $user->id)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->get()
            ->keyBy('class_session_id');

        $pendingMakeups = MakeupRequest::query()
            ->where('student_id', $user->id)
            ->where('status', MakeupRequest::STATUS_PENDING)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->pluck('class_session_id')
            ->flip();

        $payload = $sessions
            ->map(function (ClassSession $session) use ($gate, $attendances, $pendingMakeups) {
                $attendance = $attendances->get($session->id);
                $base = $gate->studentSessionPayload($session);
                $isMissed = StudentSessionMissed::isMissed($session, $attendance);

                return array_merge($base, [
                    'attendance_status' => $attendance?->status,
                    'is_missed' => $isMissed,
                    'makeup_requested' => $pendingMakeups->has($session->id),
                ]);
            })
            ->values();

        return Inertia::render('Student/Schedule', [
            'sessions' => $payload,
        ]);
    }
}
