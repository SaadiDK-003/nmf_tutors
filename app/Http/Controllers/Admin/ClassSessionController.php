<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SessionKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassSessionRequest;
use App\Http\Requests\Admin\UpdateClassSessionRequest;
use App\Models\ClassSession;
use App\Models\Course;
use App\Services\AuditLogger;
use App\Services\ClassSessionNotifier;
use App\Services\CourseMeetLinkResolver;
use App\Services\GoogleMeetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClassSessionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Sessions', [
            'courses' => Course::query()
                ->with(['teacher:id,name,availability', 'students:id,name,email'])
                ->orderBy('title')
                ->get(['id', 'title', 'teacher_id', 'default_meet_link', 'reuse_meet_link'])
                ->map(fn (Course $course) => [
                    'id' => $course->id,
                    'title' => $course->title,
                    'teacher_id' => $course->teacher_id,
                    'default_meet_link' => $course->default_meet_link,
                    'reuse_meet_link' => $course->reuse_meet_link,
                    'teacher' => $course->teacher ? [
                        'id' => $course->teacher->id,
                        'name' => $course->teacher->name,
                        'availability_slots' => $course->teacher->availabilitySlots(),
                        'availability_label' => $course->teacher->availabilityLabel(),
                    ] : null,
                    'students' => $course->students,
                ]),
            'sessions' => ClassSession::query()
                ->with([
                    'course:id,title,default_meet_link,reuse_meet_link',
                    'course.students:id,name,email',
                    'teacher:id,name,availability',
                ])
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('starts_at')
                ->get()
                ->each(function (ClassSession $session): void {
                    if (! $session->teacher) {
                        return;
                    }

                    $session->teacher->setAttribute('availability_slots', $session->teacher->availabilitySlots());
                    $session->teacher->setAttribute('availability_label', $session->teacher->availabilityLabel());
                }),
            'googleMeetReady' => app(GoogleMeetService::class)->isConfigured(),
        ]);
    }

    public function store(
        StoreClassSessionRequest $request,
        CourseMeetLinkResolver $meetResolver,
        ClassSessionNotifier $notifier,
        AuditLogger $audit,
    ): RedirectResponse {
        try {
            $course = Course::query()->with('teacher')->findOrFail($request->integer('course_id'));

            $meet = $meetResolver->resolveForCreate(
                $course,
                $request->input('meet_link'),
                $request->string('title')->toString(),
                $request->date('starts_at'),
                $request->date('ends_at'),
                $request->input('notes'),
                allowDemoFallback: true,
            );

            $session = ClassSession::query()->create([
                'course_id' => $course->id,
                'teacher_id' => $course->teacher_id,
                'title' => $request->string('title')->toString(),
                'notes' => $request->input('notes'),
                'starts_at' => $request->input('starts_at'),
                'ends_at' => $request->input('ends_at'),
                'meet_link' => $meet['meet_link'],
                'meet_code' => $meet['meet_code'],
                'google_event_id' => $meet['google_event_id'],
                'meet_is_demo' => $meet['meet_is_demo'],
                'status' => 'scheduled',
                'session_kind' => SessionKind::from($request->string('session_kind')->toString()),
                'source' => 'manual',
                'is_time_override' => false,
                'occurrence_date' => $request->date('starts_at')?->timezone(config('app.timezone'))->toDateString(),
            ]);

            if ($request->boolean('reuse_meet_link')) {
                $meetResolver->syncCourseLock($course, true, $meet['meet_link']);
            }

            $notifier->notifyScheduled($session);

            $audit->log($request->user(), 'session.scheduled', $session, [
                'title' => $session->title,
                'course_id' => $session->course_id,
                'starts_at' => $session->starts_at?->toIso8601String(),
                'ends_at' => $session->ends_at?->toIso8601String(),
            ]);

            return redirect()
                ->route('admin.sessions.index')
                ->with('success', 'Makeup class scheduled. Participants notified in-app (email if enabled in Email Notifications).');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Failed to schedule class session.', [
                'exception' => $exception->getMessage(),
            ]);
            report($exception);

            throw ValidationException::withMessages([
                'starts_at' => 'Could not schedule this class. Check the course, time, and Meet link, then try again.',
            ]);
        }
    }

    public function update(
        UpdateClassSessionRequest $request,
        ClassSession $session,
        ClassSessionNotifier $notifier,
        AuditLogger $audit,
    ): RedirectResponse {
        $beforeStarts = $session->starts_at?->copy();
        $beforeEnds = $session->ends_at?->copy();
        $beforeTitle = $session->title;

        $data = $request->validated();

        $timeChanged = isset($data['starts_at'], $data['ends_at']) && (
            ! $beforeStarts?->equalTo($request->date('starts_at'))
            || ! $beforeEnds?->equalTo($request->date('ends_at'))
        );

        if ($timeChanged && $session->source === 'schedule') {
            $data['is_time_override'] = true;
        }

        // Meet link for scheduled courses stays course-owned; keep existing unless explicitly sent.
        if ($session->source === 'schedule' && blank($data['meet_link'] ?? null)) {
            $data['meet_link'] = $session->course?->default_meet_link ?: $session->meet_link;
        }

        $session->update($data);

        $scheduleChanged = ! $beforeStarts?->equalTo($session->starts_at)
            || ! $beforeEnds?->equalTo($session->ends_at)
            || $beforeTitle !== $session->title;

        if ($scheduleChanged) {
            $notifier->notifyRescheduled($session->fresh());
            $audit->log($request->user(), 'session.rescheduled', $session, [
                'title' => $session->title,
                'before_starts_at' => $beforeStarts?->toIso8601String(),
                'after_starts_at' => $session->starts_at?->toIso8601String(),
                'before_ends_at' => $beforeEnds?->toIso8601String(),
                'after_ends_at' => $session->ends_at?->toIso8601String(),
                'is_time_override' => $session->is_time_override,
            ]);
        }

        return back()->with('success', $scheduleChanged
            ? ($timeChanged && $session->source === 'schedule'
                ? 'This day’s time updated (one-off override). Participants notified.'
                : 'Class schedule updated. Participants notified.')
            : 'Class schedule updated.');
    }
}
