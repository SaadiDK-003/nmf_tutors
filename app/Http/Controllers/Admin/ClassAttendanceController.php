<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\SessionAttendanceTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClassAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to, $teacherId, $studentId, $courseId, $q] = $this->resolvedFilters($request);

        $sessions = $this->sessionsInRange($from, $to, $teacherId, $studentId, $courseId, $q);

        // Prompt modal is optional; auto-absent still must land so the ledger
        // matches teacher "did not join" (computed) without waiting on cron.
        $tracker = app(SessionAttendanceTracker::class);
        foreach ($sessions as $session) {
            $tracker->markMissedForSession($session);
        }
        $sessions->load([
            'attendances:id,class_session_id,student_id,status,joined_at,marked_by',
        ]);

        return Inertia::render('Admin/ClassAttendance', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'teacher_id' => $teacherId,
                'student_id' => $studentId,
                'course_id' => $courseId,
                'q' => $q,
            ],
            'teachers' => User::query()
                ->where('role', Role::Teacher)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'students' => User::query()
                ->where('role', Role::Student)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'courses' => Course::query()
                ->orderBy('title')
                ->get(['id', 'title', 'teacher_id']),
            'teacherSummary' => $this->teacherSummary($sessions),
            'studentSummary' => $studentId !== null
                ? $this->studentSummary($sessions, $studentId)
                : null,
            'sessions' => $sessions->map(fn (ClassSession $session) => $this->sessionPayload($session, $studentId))->values(),
        ]);
    }

    public function updateTeacherAttendance(Request $request, ClassSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_attendance_override' => ['nullable', Rule::in(['present', 'absent', 'clear'])],
            'teacher_attendance_note' => ['nullable', 'string', 'max:500'],
        ]);

        $override = $validated['teacher_attendance_override'] ?? null;
        if ($override === 'clear') {
            $override = null;
        }

        $session->forceFill([
            'teacher_attendance_override' => $override,
            'teacher_attendance_note' => $validated['teacher_attendance_note'] ?? null,
        ])->save();

        return redirect()
            ->back(fallback: route('admin.class-attendance.index'))
            ->with('success', 'Saved teacher join mark for '.$session->title.'.');
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?int, 3: ?int, 4: ?int, 5: ?string}
     */
    protected function resolvedFilters(Request $request): array
    {
        $hasExplicitRange = $request->filled('from') || $request->filled('to');

        $validated = $request->validate([
            'from' => [$hasExplicitRange ? 'required' : 'nullable', 'date'],
            'to' => [
                $hasExplicitRange ? 'required' : 'nullable',
                'date',
                'after_or_equal:from',
                'before_or_equal:today',
            ],
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', Role::Teacher->value)),
            ],
            'student_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', Role::Student->value)),
            ],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'from.required' => 'Choose a start date.',
            'to.required' => 'Choose an end date.',
            'to.after_or_equal' => 'End date must be on or after the start date.',
            'to.before_or_equal' => 'End date cannot be in the future.',
        ]);

        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->subDays(29)->startOfDay();
        $to = isset($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        if ($hasExplicitRange && $from->diffInDays($to) > 366) {
            throw ValidationException::withMessages([
                'to' => 'Please choose dates within one year.',
            ]);
        }

        $q = isset($validated['q']) ? trim((string) $validated['q']) : '';
        $q = $q !== '' ? $q : null;

        return [
            $from,
            $to,
            isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null,
            isset($validated['student_id']) ? (int) $validated['student_id'] : null,
            isset($validated['course_id']) ? (int) $validated['course_id'] : null,
            $q,
        ];
    }

    /**
     * @return Collection<int, ClassSession>
     */
    protected function sessionsInRange(
        Carbon $from,
        Carbon $to,
        ?int $teacherId,
        ?int $studentId,
        ?int $courseId,
        ?string $q = null,
    ) {
        $query = ClassSession::query()
            ->with([
                'teacher:id,name',
                'course:id,title,teacher_id',
                'attendances:id,class_session_id,student_id,status,joined_at,marked_by',
            ])
            ->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$from, $to])
            ->orderByDesc('starts_at');

        if ($teacherId !== null) {
            $query->where('teacher_id', $teacherId);
        }

        if ($courseId !== null) {
            $query->where('course_id', $courseId);
        }

        if ($studentId !== null) {
            $query->whereHas('course.students', fn ($students) => $students->where('users.id', $studentId));
        }

        if ($q !== null) {
            $like = '%'.$q.'%';
            $query->where(function ($search) use ($q, $like): void {
                $search->where('class_sessions.title', 'like', $like)
                    ->orWhereHas('course', fn ($course) => $course->where('title', 'like', $like))
                    ->orWhereHas('teacher', fn ($teacher) => $teacher->where('name', 'like', $like))
                    ->orWhereHas(
                        'course.students',
                        fn ($students) => $students->where('users.name', 'like', $like),
                    );

                if (ctype_digit($q)) {
                    $search->orWhere('class_sessions.id', (int) $q);
                }
            });
        }

        return $query->limit(500)->get();
    }

    /**
     * @param  Collection<int, ClassSession>  $sessions
     * @return array{
     *     scheduled: int,
     *     teacher_present: int,
     *     teacher_upcoming: int,
     *     teacher_pending: int,
     *     teacher_absent: int,
     *     students_present: int,
     *     students_absent: int
     * }
     */
    protected function teacherSummary($sessions): array
    {
        $teacherPresent = 0;
        $teacherUpcoming = 0;
        $teacherPending = 0;
        $teacherAbsent = 0;
        $studentsPresent = 0;
        $studentsAbsent = 0;

        foreach ($sessions as $session) {
            $status = $session->teacherAttendanceStatus();

            if ($status === 'present') {
                $teacherPresent++;
            } elseif ($status === 'upcoming') {
                $teacherUpcoming++;
            } elseif ($status === 'pending') {
                $teacherPending++;
            } else {
                $teacherAbsent++;
            }

            foreach ($session->attendances as $row) {
                if ($row->status === 'present' || $row->status === 'late') {
                    $studentsPresent++;
                } elseif ($row->status === 'absent') {
                    $studentsAbsent++;
                }
            }
        }

        return [
            'scheduled' => $sessions->count(),
            'teacher_present' => $teacherPresent,
            'teacher_upcoming' => $teacherUpcoming,
            'teacher_pending' => $teacherPending,
            'teacher_absent' => $teacherAbsent,
            'students_present' => $studentsPresent,
            'students_absent' => $studentsAbsent,
        ];
    }

    /**
     * @param  Collection<int, ClassSession>  $sessions
     * @return array{
     *     student_id: int,
     *     present: int,
     *     absent: int,
     *     late: int,
     *     total: int,
     *     teacher_no_shows_while_present: int
     * }
     */
    protected function studentSummary($sessions, int $studentId): array
    {
        $present = 0;
        $absent = 0;
        $late = 0;
        $teacherNoShowsWhilePresent = 0;

        foreach ($sessions as $session) {
            /** @var SessionAttendance|null $row */
            $row = $session->attendances->firstWhere('student_id', $studentId);
            $status = $row?->status;

            if ($status === 'present') {
                $present++;
                if ($session->teacherAttendanceStatus() === 'absent') {
                    $teacherNoShowsWhilePresent++;
                }
            } elseif ($status === 'late') {
                $late++;
            } elseif ($status === 'absent') {
                $absent++;
            }
        }

        return [
            'student_id' => $studentId,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'total' => $present + $absent + $late,
            'teacher_no_shows_while_present' => $teacherNoShowsWhilePresent,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function sessionPayload(ClassSession $session, ?int $studentId): array
    {
        $present = $session->attendances->whereIn('status', ['present', 'late'])->count();
        $absent = $session->attendances->where('status', 'absent')->count();
        $studentRow = $studentId !== null
            ? $session->attendances->firstWhere('student_id', $studentId)
            : null;

        return [
            'id' => $session->id,
            'title' => $session->title,
            'starts_at' => optional($session->starts_at)?->toIso8601String(),
            'ends_at' => optional($session->ends_at)?->toIso8601String(),
            'status' => $session->status,
            'source' => $session->source,
            'course' => $session->course ? [
                'id' => $session->course->id,
                'title' => $session->course->title,
            ] : null,
            'teacher' => $session->teacher ? [
                'id' => $session->teacher->id,
                'name' => $session->teacher->name,
            ] : null,
            'teacher_joined_at' => optional($session->teacher_joined_at)?->toIso8601String(),
            'teacher_attendance_status' => $session->teacherAttendanceStatus(),
            'teacher_attendance_override' => $session->teacher_attendance_override,
            'teacher_attendance_note' => $session->teacher_attendance_note,
            'students_present' => $present,
            'students_absent' => $absent,
            'student_status' => $studentRow?->status,
            'student_joined_at' => optional($studentRow?->joined_at)?->toIso8601String(),
        ];
    }
}
