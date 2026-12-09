<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\SessionKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassSessionRequest;
use App\Http\Requests\Admin\UpdateClassSessionRequest;
use App\Models\ClassSession;
use App\Models\Course;
use App\Services\AuditLogger;
use App\Services\ClassSessionNotifier;
use App\Services\CourseMeetLinkResolver;
use App\Services\MeetJoinGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function index(MeetJoinGate $gate): JsonResponse
    {
        $sessions = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->where('status', '!=', 'cancelled')
            ->where('starts_at', '>=', now()->subDay())
            ->orderBy('starts_at')
            ->limit(60)
            ->get()
            ->map(function (ClassSession $session) use ($gate) {
                $payload = $gate->studentSessionPayload($session);
                $payload['course'] = $session->course?->only(['id', 'title']);
                $payload['teacher'] = $session->teacher?->only(['id', 'name']);

                return $payload;
            })
            ->values();

        $courses = Course::query()
            ->with('teacher:id,name')
            ->orderBy('title')
            ->get(['id', 'title', 'teacher_id'])
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
                'teacher_id' => $course->teacher_id,
                'teacher' => $course->teacher?->only(['id', 'name']),
            ])
            ->values();

        return response()->json([
            'sessions' => $sessions,
            'courses' => $courses,
        ]);
    }

    public function store(
        StoreClassSessionRequest $request,
        CourseMeetLinkResolver $meetResolver,
        ClassSessionNotifier $notifier,
        AuditLogger $audit,
    ): JsonResponse {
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

            return response()->json([
                'message' => 'Class scheduled.',
                'session' => ['id' => $session->id],
            ], 201);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Mobile admin failed to schedule class session.', [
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
    ): JsonResponse {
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
            ]);
        }

        return response()->json([
            'message' => $scheduleChanged ? 'Class schedule updated.' : 'Class updated.',
            'session' => ['id' => $session->id],
        ]);
    }
}
