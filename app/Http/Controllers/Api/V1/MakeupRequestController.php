<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\MakeupRequest;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\MakeupClassRequestedNotification;
use App\Services\AdminAlertNotifier;
use App\Support\StudentSessionMissed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class MakeupRequestController extends Controller
{
    public function store(Request $request, ClassSession $session): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorize('view', $session);

        abort_unless($user->isStudent(), 403);

        $enrolled = $user->enrolledCourses()->whereKey($session->course_id)->exists();
        abort_unless($enrolled, 403);

        $attendance = SessionAttendance::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $user->id)
            ->first();

        if (! StudentSessionMissed::isMissed($session, $attendance)) {
            throw ValidationException::withMessages([
                'session' => 'This class is not marked as missed.',
            ]);
        }

        $existing = MakeupRequest::query()
            ->where('class_session_id', $session->id)
            ->where('student_id', $user->id)
            ->first();

        if ($existing?->isPending()) {
            return response()->json([
                'message' => 'Makeup request already sent to admin.',
                'makeup_requested' => true,
            ]);
        }

        $makeup = MakeupRequest::query()->updateOrCreate(
            [
                'class_session_id' => $session->id,
                'student_id' => $user->id,
            ],
            [
                'status' => MakeupRequest::STATUS_PENDING,
            ],
        );

        $session->loadMissing(['course', 'teacher']);
        $notification = new MakeupClassRequestedNotification($makeup, $session, $user);

        app(AdminAlertNotifier::class)->notify(
            $notification,
            'admin.makeup_requested',
            'makeup_requested:'.$makeup->id,
        );

        $teacher = $session->teacher;

        if ($teacher && $teacher->is_active && ! $teacher->isAdmin()) {
            Notification::send($teacher, $notification);
        }

        return response()->json([
            'message' => 'Makeup request sent to admin.',
            'makeup_requested' => true,
        ], 201);
    }
}
