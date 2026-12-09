<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\User;
use App\Services\MeetJoinGate;
use App\Services\SessionAttendanceTracker;
use App\Support\MeetLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionJoinController extends Controller
{
    public function __invoke(
        Request $request,
        ClassSession $session,
        MeetJoinGate $gate,
        SessionAttendanceTracker $attendanceTracker,
    ): JsonResponse {
        $this->authorize('view', $session);

        /** @var User $user */
        $user = $request->user();
        $state = $gate->stateFor($session);

        if (! $gate->userCanAccessMeet($user, $session)) {
            return response()->json([
                'can_join' => false,
                'join_status' => $state['status'],
                'join_message' => $state['message'],
                'join_opens_at' => $state['opens_at'],
                'join_ends_at' => $state['ends_at'],
                'meet_url' => null,
            ], 422);
        }

        if (! MeetLink::isAllowed($session->meet_link)) {
            return response()->json([
                'can_join' => false,
                'join_status' => 'missing',
                'join_message' => 'This class does not have a valid Google Meet link.',
                'join_opens_at' => $state['opens_at'],
                'join_ends_at' => $state['ends_at'],
                'meet_url' => null,
            ], 422);
        }

        if ($user->isStudent()) {
            $attendanceTracker->recordStudentMeetJoin($session, $user);
        }

        return response()->json([
            'can_join' => true,
            'join_status' => $state['status'],
            'join_message' => $state['message'],
            'join_opens_at' => $state['opens_at'],
            'join_ends_at' => $state['ends_at'],
            'meet_url' => $session->meet_link,
        ]);
    }
}
