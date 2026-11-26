<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\RegistrationOptionGroup;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\CourseScheduleSetNotification;
use App\Services\ExpireStaleClassAlerts;
use App\Services\MeetJoinGate;
use App\Services\RegistrationCatalogService;
use App\Support\ClassTimetableLink;
use App\Support\StudentSessionMissed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request, MeetJoinGate $gate, ExpireStaleClassAlerts $expireStaleClassAlerts): Response
    {
        $user = $request->user();
        $isStaff = $user->isAdmin() || $user->isTeacher();

        $expireStaleClassAlerts->forUser($user);

        $rows = $user
            ->notifications()
            ->latest()
            ->limit(80)
            ->get();

        $sessionIds = $rows
            ->map(fn ($notification) => $notification->data['class_session_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $sessions = ClassSession::query()
            ->whereIn('id', $sessionIds)
            ->get()
            ->keyBy('id');

        $attendancesBySessionId = collect();
        if ($user->isStudent() && $sessionIds->isNotEmpty()) {
            $attendancesBySessionId = SessionAttendance::query()
                ->where('student_id', $user->id)
                ->whereIn('class_session_id', $sessionIds)
                ->get()
                ->keyBy('class_session_id');
        }

        $applicantIds = $rows
            ->map(fn ($notification) => ($notification->data['type'] ?? null) === 'teacher_application'
                ? ($notification->data['applicant_id'] ?? null)
                : null)
            ->filter()
            ->unique()
            ->values();

        $applicants = User::query()
            ->whereIn('id', $applicantIds)
            ->get(['id', 'name', 'subjects', 'subjects_other'])
            ->keyBy('id');

        $catalogs = app(RegistrationCatalogService::class);

        $notifications = $rows->map(function ($notification) use ($user, $isStaff, $gate, $sessions, $attendancesBySessionId, $applicants, $catalogs) {
            $data = $notification->data;
            $sessionId = $data['class_session_id'] ?? null;
            $session = $sessionId ? $sessions->get($sessionId) : null;
            $attendance = $sessionId ? $attendancesBySessionId->get($sessionId) : null;
            $section = $this->resolveSection($session, $data, $user, $attendance);
            $meetLink = null;
            $joinUrl = null;
            $isMakeupRequest = ($data['type'] ?? null) === 'makeup_requested';
            $applicantId = $data['applicant_id'] ?? null;
            $applicant = $applicantId ? $applicants->get($applicantId) : null;

            if ($section !== 'missed' && $session?->meet_link && ! $isMakeupRequest) {
                if ($isStaff || ($user->can('view', $session) && $gate->windowIsOpen($session))) {
                    // Always use the portal join route so Meet clicks are attendance-tracked.
                    $joinUrl = route('sessions.join', $session);
                }
            }

            $isCourseScheduleSet = ($data['type'] ?? null) === 'course_schedule_set';
            $courseSchedulePayload = $isCourseScheduleSet
                ? $this->courseScheduleSetDisplayPayload($user, $data)
                : null;

            return [
                'id' => $notification->id,
                'type' => $data['type'] ?? class_basename($notification->type),
                'title' => $this->resolveTitle($data, $session, $section),
                'body' => $courseSchedulePayload['body']
                    ?? $this->resolveBody($data, $session, $section, $applicant, $catalogs),
                'section' => $section,
                'is_missed' => $section === 'missed',
                'meet_link' => $meetLink,
                'join_url' => $joinUrl,
                'action_url' => $section === 'missed' && ! $isMakeupRequest
                    ? null
                    : ($courseSchedulePayload['action_url']
                        ?? $this->resolveActionUrl($user, $data, $isMakeupRequest ? null : $session)),
                'action_label' => $courseSchedulePayload['action_label']
                    ?? ($data['action_label'] ?? 'Open'),
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at,
                'class_session_id' => $session?->id,
                'class_ends_at' => $session?->ends_at?->toIso8601String(),
                'from_timetable' => false,
                'support_ticket_id' => $data['support_ticket_id'] ?? null,
                'applicant_id' => $data['applicant_id'] ?? null,
                'count' => max(1, (int) ($data['count'] ?? 1)),
            ];
        });

        $notifications = $this->collapseStackableAlerts($notifications);

        $missedFromNotifications = $notifications->where('section', 'missed')->values();
        $coveredSessionIds = $missedFromNotifications
            ->pluck('class_session_id')
            ->filter()
            ->all();

        $missedFromTimetable = $this->missedSessionsForUser($user, $coveredSessionIds)
            ->map(fn (ClassSession $session) => [
                'id' => 'session-'.$session->id,
                'type' => 'missed_class',
                'title' => 'Missed class',
                'body' => $session->title.' · You missed this class · '.$session->formatWhen(),
                'section' => 'missed',
                'is_missed' => true,
                'meet_link' => null,
                'join_url' => null,
                'action_url' => null,
                'action_label' => 'Open',
                'read_at' => now()->toIso8601String(),
                'created_at' => $session->ends_at?->toIso8601String() ?? $session->starts_at?->toIso8601String(),
                'class_session_id' => $session->id,
                'class_ends_at' => $session->ends_at?->toIso8601String(),
                'from_timetable' => true,
                'count' => 1,
            ]);

        $missed = $this->sortAlertsNewestFirst(
            $this->collapseStackableAlerts(
                $missedFromNotifications->concat($missedFromTimetable)->values()
            )
        );

        return Inertia::render('Notifications/Index', [
            'upcoming' => $this->sortAlertsNewestFirst($notifications->where('section', 'upcoming')->values()),
            'missed' => $missed,
            'other' => $this->sortAlertsNewestFirst($notifications->where('section', 'other')->values()),
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        // Synthetic missed-timetable rows are not database notifications.
        if (str_starts_with($id, 'session-')) {
            return back();
        }

        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $this->markStackAsRead($request->user(), $notification);

        $data = $notification->data;
        $actionUrl = $data['action_url'] ?? null;
        $sessionId = $data['class_session_id'] ?? null;

        if ($sessionId) {
            $session = ClassSession::query()->find($sessionId);
            if ($session) {
                $actionUrl = ClassTimetableLink::pathFor($request->user(), $session);
            }
        } elseif (($data['type'] ?? null) === 'course_schedule_set') {
            $courseSchedulePayload = $this->courseScheduleSetDisplayPayload($request->user(), $data);
            if (is_string($courseSchedulePayload['action_url'] ?? null)) {
                $actionUrl = $courseSchedulePayload['action_url'];
            }
        }

        if (
            $request->boolean('follow')
            && is_string($actionUrl)
            && str_starts_with($actionUrl, '/')
            && ! str_starts_with($actionUrl, '//')
        ) {
            return redirect($actionUrl);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Past timetable classes that should appear as Missed alerts.
     * Staff never get synthetic "you missed" rows. Students only see classes
     * explicitly marked absent (unmarked attendance is not a missed alert).
     *
     * @param  list<int|string>  $excludeSessionIds
     * @return Collection<int, ClassSession>
     */
    protected function missedSessionsForUser(User $user, array $excludeSessionIds): Collection
    {
        if (! $user->isStudent()) {
            return collect();
        }

        $courseIds = $user->enrolledCourses()->pluck('courses.id');
        if ($courseIds->isEmpty()) {
            return collect();
        }

        $sessions = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->where('status', '!=', 'cancelled')
            ->where('ends_at', '<', now())
            ->whereIn('course_id', $courseIds)
            ->when($excludeSessionIds !== [], fn ($q) => $q->whereNotIn('id', $excludeSessionIds))
            ->orderByDesc('ends_at')
            ->limit(40)
            ->get();

        if ($sessions->isEmpty()) {
            return collect();
        }

        $attendances = SessionAttendance::query()
            ->where('student_id', $user->id)
            ->whereIn('class_session_id', $sessions->pluck('id'))
            ->get()
            ->keyBy('class_session_id');

        return $sessions
            ->filter(fn (ClassSession $session) => StudentSessionMissed::isAlertMissed(
                $session,
                $attendances->get($session->id),
            ))
            ->values();
    }

    /**
     * Prefer a deep link that opens the class day popup on the timetable.
     *
     * @param  array<string, mixed>  $data
     */
    protected function resolveActionUrl(User $user, array $data, ?ClassSession $session): ?string
    {
        if ($session) {
            return ClassTimetableLink::pathFor($user, $session);
        }

        $actionUrl = $data['action_url'] ?? null;

        return is_string($actionUrl) ? $actionUrl : null;
    }

    /**
     * Refresh weekly-schedule alerts from the live timetable so per-day times stay accurate.
     *
     * @param  array<string, mixed>  $data
     * @return array{body: string, action_url: string, action_label: string}|null
     */
    protected function courseScheduleSetDisplayPayload(User $user, array $data): ?array
    {
        $courseId = $data['course_id'] ?? null;
        if (! is_numeric($courseId)) {
            return null;
        }

        $course = Course::query()->with('weeklySchedule')->find((int) $courseId);
        $schedule = $course?->weeklySchedule;
        if ($course === null || $schedule === null) {
            return null;
        }

        $payload = (new CourseScheduleSetNotification($course, $schedule))->toArray($user);

        return [
            'body' => (string) ($payload['body'] ?? $data['body'] ?? ''),
            'action_url' => (string) ($payload['action_url'] ?? '/student/schedule'),
            'action_label' => (string) ($payload['action_label'] ?? 'Open timetable'),
        ];
    }

    /**
     * Collapse stacked alerts of the same kind into one row with a count.
     * Preserves first-seen order (rows are already newest-first from the query).
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    protected function collapseStackableAlerts(Collection $items): Collection
    {
        $order = [];
        $groups = [];

        foreach ($items as $item) {
            $key = $this->stackKey($item) ?? 'unique:'.$item['id'];

            if (! isset($groups[$key])) {
                $item['count'] = max(1, (int) ($item['count'] ?? 1));
                $groups[$key] = $item;
                $order[] = $key;

                continue;
            }

            $groups[$key]['count'] = max(1, (int) ($groups[$key]['count'] ?? 1))
                + max(1, (int) ($item['count'] ?? 1));

            if (($groups[$key]['read_at'] ?? null) !== null && ($item['read_at'] ?? null) === null) {
                $groups[$key]['read_at'] = null;
            }
        }

        return collect($order)->map(fn (string $key) => $groups[$key])->values();
    }

    /**
     * Unread / new alerts first, then newest by time.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    protected function sortAlertsNewestFirst(Collection $items): Collection
    {
        return $items
            ->sort(function (array $left, array $right) {
                $leftUnread = ($left['read_at'] ?? null) === null ? 0 : 1;
                $rightUnread = ($right['read_at'] ?? null) === null ? 0 : 1;

                if ($leftUnread !== $rightUnread) {
                    return $leftUnread <=> $rightUnread;
                }

                $leftTime = strtotime((string) ($left['created_at'] ?? '')) ?: 0;
                $rightTime = strtotime((string) ($right['created_at'] ?? '')) ?: 0;

                return $rightTime <=> $leftTime;
            })
            ->values();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function stackKey(array $item): ?string
    {
        return match ($item['type'] ?? null) {
            'support_ticket_reply' => filled($item['support_ticket_id'] ?? null)
                ? 'support_ticket_reply:'.$item['support_ticket_id']
                : null,
            'support_ticket_opened' => filled($item['support_ticket_id'] ?? null)
                ? 'support_ticket_opened:'.$item['support_ticket_id']
                : null,
            'student_application' => filled($item['applicant_id'] ?? null)
                ? 'student_application:'.$item['applicant_id']
                : null,
            'teacher_application' => filled($item['applicant_id'] ?? null)
                ? 'teacher_application:'.$item['applicant_id']
                : null,
            'class_scheduled', 'class_rescheduled', 'makeup_class_scheduled' => filled($item['class_session_id'] ?? null)
                ? 'class_schedule:'.$item['class_session_id']
                : null,
            default => null,
        };
    }

    protected function markStackAsRead(User $user, mixed $notification): void
    {
        $notification->markAsRead();

        $data = $notification->data;
        $type = $data['type'] ?? null;

        $query = $user->unreadNotifications();

        if ($type === 'support_ticket_reply' && filled($data['support_ticket_id'] ?? null)) {
            $query->where('data->type', 'support_ticket_reply')
                ->where('data->support_ticket_id', $data['support_ticket_id']);
        } elseif ($type === 'support_ticket_opened' && filled($data['support_ticket_id'] ?? null)) {
            $query->where('data->type', 'support_ticket_opened')
                ->where('data->support_ticket_id', $data['support_ticket_id']);
        } elseif ($type === 'student_application' && filled($data['applicant_id'] ?? null)) {
            $query->where('data->type', 'student_application')
                ->where('data->applicant_id', $data['applicant_id']);
        } elseif ($type === 'teacher_application' && filled($data['applicant_id'] ?? null)) {
            $query->where('data->type', 'teacher_application')
                ->where('data->applicant_id', $data['applicant_id']);
        } elseif (in_array($type, ['class_scheduled', 'class_rescheduled', 'makeup_class_scheduled'], true) && filled($data['class_session_id'] ?? null)) {
            $query->whereIn('data->type', ['class_scheduled', 'class_rescheduled', 'makeup_class_scheduled'])
                ->where('data->class_session_id', $data['class_session_id']);
        } else {
            return;
        }

        $query->get()->each->markAsRead();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveSection(
        ?ClassSession $session,
        array $data = [],
        ?User $user = null,
        ?SessionAttendance $attendance = null,
    ): string {
        if (($data['type'] ?? null) === 'makeup_requested') {
            return 'other';
        }

        if (($data['type'] ?? null) === 'missed_class' && $user?->isStudent() === true) {
            return 'missed';
        }

        if (! $session || ! $session->ends_at) {
            return 'other';
        }

        if ($session->status === 'cancelled') {
            return 'other';
        }

        if ($session->ends_at->isFuture()) {
            return 'upcoming';
        }

        // Past classes: only students with an explicit "absent" mark land in Missed.
        $isMissedAlert = $user?->isStudent() === true
            && StudentSessionMissed::isAlertMissed($session, $attendance);

        return $isMissedAlert ? 'missed' : 'other';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveTitle(array $data, ?ClassSession $session, string $section): string
    {
        if (($data['type'] ?? null) === 'makeup_requested') {
            return (string) ($data['title'] ?? 'Makeup class requested');
        }

        if ($section === 'missed' && $session) {
            return 'Missed class';
        }

        return (string) ($data['title'] ?? 'Notification');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveBody(
        array $data,
        ?ClassSession $session,
        string $section,
        ?User $applicant = null,
        ?RegistrationCatalogService $catalogs = null,
    ): string {
        if (($data['type'] ?? null) === 'makeup_requested') {
            return (string) ($data['body'] ?? '');
        }

        if (($data['type'] ?? null) === 'teacher_application' && $applicant) {
            return ($catalogs ?? app(RegistrationCatalogService::class))
                ->teacherApplicationAlertBody($applicant);
        }

        if (! $session) {
            return $this->sanitizeAlertBody((string) ($data['body'] ?? ''), $catalogs);
        }

        $when = $session->formatWhen();

        if ($section === 'missed') {
            return $session->title.' · You missed this class · '.$when;
        }

        return match ($data['type'] ?? null) {
            'class_scheduled', 'makeup_class_scheduled' => $session->title.' · '.$when,
            'class_rescheduled' => $session->title.' · '.$when,
            'class_reminder' => match ($data['window'] ?? null) {
                '10m' => $session->title.' · Join Meet is open · '.$when,
                '1h' => $session->title.' starts in about 1 hour · '.$when,
                '24h' => $session->title.' is tomorrow · '.$when,
                default => $session->title.' · '.$when,
            },
            default => $this->sanitizeAlertBody(
                (string) ($data['body'] ?? $session->title.' · '.$when),
                $catalogs,
            ),
        };
    }

    protected function sanitizeAlertBody(string $body, ?RegistrationCatalogService $catalogs = null): string
    {
        if ($body === '' || ! str_contains($body, '[')) {
            return $body;
        }

        return (string) preg_replace_callback(
            '/\[[^\[\]]*\]/',
            function (array $matches) use ($catalogs): string {
                $decoded = json_decode($matches[0], true);
                if (! is_array($decoded)) {
                    return $matches[0];
                }

                $service = $catalogs ?? app(RegistrationCatalogService::class);
                $joined = $service->joinedLabelsForValues(
                    RegistrationOptionGroup::KEY_SUBJECTS,
                    $decoded,
                );

                return $joined ?? $matches[0];
            },
            $body,
        );
    }
}
