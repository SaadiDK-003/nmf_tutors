<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Services\MeetJoinGate;
use App\Services\SessionAttendanceTracker;
use App\Support\MeetLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SessionJoinController extends Controller
{
    public function __invoke(
        Request $request,
        ClassSession $session,
        MeetJoinGate $gate,
        SessionAttendanceTracker $attendanceTracker,
    ): RedirectResponse {
        $this->authorize('view', $session);

        $user = $request->user();

        if (! $gate->userCanAccessMeet($user, $session)) {
            $state = $gate->stateFor($session);

            return redirect()
                ->back(fallback: route('dashboard'))
                ->with('error', $state['message']);
        }

        if (! MeetLink::isAllowed($session->meet_link)) {
            return redirect()
                ->back(fallback: route('dashboard'))
                ->with('error', 'This class does not have a valid Google Meet link.');
        }

        if ($user->isStudent()) {
            $attendanceTracker->recordStudentMeetJoin($session, $user);
        }

        $isAssignedTeacher = (int) $session->teacher_id === (int) $user->id && ($user->isTeacher() || $user->isAdmin());

        if ($isAssignedTeacher && $gate->windowIsOpen($session)) {
            $attendanceTracker->recordTeacherMeetJoin($session);
        }

        return redirect()->away($session->meet_link);
    }
}
