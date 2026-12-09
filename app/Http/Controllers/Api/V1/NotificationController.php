<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\ExpireStaleClassAlerts;
use App\Services\MeetJoinGate;
use App\Support\StudentSessionMissed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class NotificationController extends Controller
{
    public function index(Request $request, MeetJoinGate $gate, ExpireStaleClassAlerts $expireStaleClassAlerts): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $expireStaleClassAlerts->forUser($user);

        $rows = $user->notifications()->latest()->limit(80)->get();

        $sessionIds = $rows
            ->map(fn ($notification) => $notification->data['class_session_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $sessions = ClassSession::query()
            ->whereIn('id', $sessionIds)
            ->get()
            ->keyBy('id');

        $attendancesBySessionId = SessionAttendance::query()
            ->where('student_id', $user->id)
            ->whereIn('class_session_id', $sessionIds)
            ->get()
            ->keyBy('class_session_id');

        $notifications = $rows->map(function ($notification) use ($user, $gate, $sessions, $attendancesBySessionId) {
            $data = $notification->data;
            $sessionId = $data['class_session_id'] ?? null;
            $session = $sessionId ? $sessions->get($sessionId) : null;
            $attendance = $sessionId ? $attendancesBySessionId->get($sessionId) : null;
            $section = $this->resolveSection($session, $data, $attendance);
            $joinUrl = null;

            if ($section !== 'missed' && $session?->meet_link && ($data['type'] ?? null) !== 'makeup_requested') {
                if ($user->can('view', $session) && $gate->windowIsOpen($session)) {
                    $joinUrl = url('/api/v1/sessions/'.$session->id.'/join');
                }
            }

            return [
                'id' => $notification->id,
                'type' => $data['type'] ?? class_basename($notification->type),
                'title' => $data['title'] ?? ($session?->title ?? 'Notification'),
                'body' => $data['body'] ?? ($session?->formatWhen() ?? ''),
                'section' => $section,
                'is_missed' => $section === 'missed',
                'join_url' => $joinUrl,
                'action_url' => $data['action_url'] ?? null,
                'action_label' => $data['action_label'] ?? 'Open',
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
                'class_session_id' => $session?->id,
                'from_timetable' => false,
                'count' => max(1, (int) ($data['count'] ?? 1)),
            ];
        });

        $missedFromNotifications = $notifications->where('section', 'missed')->values();
        $coveredSessionIds = $missedFromNotifications->pluck('class_session_id')->filter()->all();

        $missedFromTimetable = $this->missedSessionsForUser($user, $coveredSessionIds)
            ->map(fn (ClassSession $session) => [
                'id' => 'session-'.$session->id,
                'type' => 'missed_class',
                'title' => 'Missed class',
                'body' => $session->title.' · You missed this class · '.$session->formatWhen(),
                'section' => 'missed',
                'is_missed' => true,
                'join_url' => null,
                'action_url' => null,
                'action_label' => 'Open',
                'read_at' => now()->toIso8601String(),
                'created_at' => $session->ends_at?->toIso8601String() ?? $session->starts_at?->toIso8601String(),
                'class_session_id' => $session->id,
                'from_timetable' => true,
                'count' => 1,
            ]);

        $missed = $missedFromNotifications->concat($missedFromTimetable)->values()
            ->sortByDesc('created_at')
            ->values();

        return response()->json([
            'upcoming' => $notifications->where('section', 'upcoming')->values(),
            'missed' => $missed,
            'other' => $notifications->where('section', 'other')->values(),
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        if (str_starts_with($id, 'session-')) {
            return response()->json(['message' => 'OK']);
        }

        /** @var DatabaseNotification $notification */
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return response()->json([
            'message' => 'Marked as read.',
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'message' => 'All notifications marked as read.',
            'unread_count' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveSection(?ClassSession $session, array $data, ?SessionAttendance $attendance): string
    {
        if (($data['type'] ?? null) === 'makeup_requested') {
            return 'other';
        }

        if ($session && StudentSessionMissed::isMissed($session, $attendance)) {
            return 'missed';
        }

        if ($session && $session->ends_at && $session->ends_at->isFuture()) {
            return 'upcoming';
        }

        if ($session && $session->starts_at && $session->starts_at->isFuture()) {
            return 'upcoming';
        }

        return 'other';
    }

    /**
     * @param  list<int|string>  $excludeSessionIds
     * @return Collection<int, ClassSession>
     */
    protected function missedSessionsForUser(User $user, array $excludeSessionIds): Collection
    {
        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $sessions = ClassSession::query()
            ->whereIn('course_id', $courseIds)
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->when($excludeSessionIds !== [], fn ($q) => $q->whereNotIn('id', $excludeSessionIds))
            ->orderByDesc('ends_at')
            ->limit(40)
            ->get();

        $attendances = SessionAttendance::query()
            ->where('student_id', $user->id)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->get()
            ->keyBy('class_session_id');

        return $sessions
            ->filter(fn (ClassSession $session) => StudentSessionMissed::isMissed(
                $session,
                $attendances->get($session->id),
            ))
            ->values();
    }
}
