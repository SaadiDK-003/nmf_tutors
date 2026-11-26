<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to, $studentId, $courseId] = $this->resolvedFilters($request);

        $studentAttendance = ($studentId !== null || $courseId !== null)
            ? $this->attendanceRecord($from, $to, $studentId, $courseId)
            : null;

        return Inertia::render('Admin/Reports', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'student_id' => $studentId,
                'course_id' => $courseId,
            ],
            'range' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'students' => User::query()
                ->where('role', Role::Student)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'courses' => Course::query()
                ->orderBy('title')
                ->get(['id', 'title']),
            'attendanceTrends' => $this->attendanceTrends($from, $to),
            'tutorWorkload' => $this->tutorWorkload($from, $to),
            'engagement' => $this->engagement($from, $to),
            'studentAttendance' => $studentAttendance,
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?int, 3: ?int}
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
            'student_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', Role::Student->value)
                    ->where('is_active', true)),
            ],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ], [
            'from.required' => 'Choose a start date.',
            'from.date' => 'Enter a valid start date.',
            'to.required' => 'Choose an end date.',
            'to.date' => 'Enter a valid end date.',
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
                'to' => 'Choose a date range of at most 366 days.',
            ]);
        }

        $studentId = isset($validated['student_id']) ? (int) $validated['student_id'] : null;
        $courseId = isset($validated['course_id']) ? (int) $validated['course_id'] : null;

        return [$from, $to, $studentId, $courseId];
    }

    /**
     * @return list<array{date: string, present: int, late: int, absent: int, excused: int, total: int}>
     */
    protected function attendanceTrends(Carbon $from, Carbon $to): array
    {
        $rows = SessionAttendance::query()
            ->selectRaw('DATE(class_sessions.starts_at) as day, session_attendances.status, COUNT(*) as total')
            ->join('class_sessions', 'class_sessions.id', '=', 'session_attendances.class_session_id')
            ->whereBetween('class_sessions.starts_at', [$from, $to])
            ->groupBy('day', 'session_attendances.status')
            ->orderBy('day')
            ->get();

        $byDay = [];
        foreach ($rows as $row) {
            $day = (string) $row->day;
            $byDay[$day] ??= [
                'date' => $day,
                'present' => 0,
                'late' => 0,
                'absent' => 0,
                'excused' => 0,
                'total' => 0,
            ];
            $status = (string) $row->status;
            if (isset($byDay[$day][$status])) {
                $byDay[$day][$status] = (int) $row->total;
            }
            $byDay[$day]['total'] += (int) $row->total;
        }

        return array_values($byDay);
    }

    /**
     * @return list<array{teacher_id: int, name: string, sessions: int, completed: int, students_marked: int, completion_pct: int}>
     */
    protected function tutorWorkload(Carbon $from, Carbon $to): array
    {
        $sessionCounts = ClassSession::query()
            ->selectRaw('teacher_id, COUNT(*) as sessions, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', ['completed'])
            ->whereBetween('starts_at', [$from, $to])
            ->groupBy('teacher_id')
            ->get()
            ->keyBy('teacher_id');

        $attendanceCounts = SessionAttendance::query()
            ->selectRaw('class_sessions.teacher_id, COUNT(session_attendances.id) as students_marked')
            ->join('class_sessions', 'class_sessions.id', '=', 'session_attendances.class_session_id')
            ->whereBetween('class_sessions.starts_at', [$from, $to])
            ->groupBy('class_sessions.teacher_id')
            ->pluck('students_marked', 'teacher_id');

        $teachers = User::query()
            ->where('role', Role::Teacher)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return $teachers->map(function (User $teacher) use ($sessionCounts, $attendanceCounts) {
            $row = $sessionCounts->get($teacher->id);
            $sessions = (int) ($row->sessions ?? 0);
            $completed = (int) ($row->completed ?? 0);

            return [
                'teacher_id' => $teacher->id,
                'name' => $teacher->name,
                'sessions' => $sessions,
                'completed' => $completed,
                'students_marked' => (int) ($attendanceCounts[$teacher->id] ?? 0),
                'completion_pct' => $sessions > 0 ? (int) round(($completed / $sessions) * 100) : 0,
            ];
        })
            ->sortByDesc('sessions')
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     sessions_total: int,
     *     sessions_completed: int,
     *     sessions_completion_pct: int,
     *     attendance_marks: int,
     *     attendance_present: int,
     *     attendance_present_pct: int,
     *     assignments: int,
     *     submissions: int,
     *     homework_turn_in_pct: int,
     *     open_tickets: int,
     *     active_teachers: int,
     *     active_students: int
     * }
     */
    protected function engagement(Carbon $from, Carbon $to): array
    {
        $sessionsTotal = ClassSession::query()->whereBetween('starts_at', [$from, $to])->count();
        $sessionsCompleted = ClassSession::query()
            ->whereBetween('starts_at', [$from, $to])
            ->where('status', 'completed')
            ->count();
        $attendanceMarks = SessionAttendance::query()
            ->join('class_sessions', 'class_sessions.id', '=', 'session_attendances.class_session_id')
            ->whereBetween('class_sessions.starts_at', [$from, $to])
            ->count();
        $attendancePresent = SessionAttendance::query()
            ->join('class_sessions', 'class_sessions.id', '=', 'session_attendances.class_session_id')
            ->whereBetween('class_sessions.starts_at', [$from, $to])
            ->where('session_attendances.status', 'present')
            ->count();
        $assignments = Assignment::query()->whereBetween('created_at', [$from, $to])->count();
        $submissions = AssignmentSubmission::query()->whereBetween('created_at', [$from, $to])->count();

        return [
            'sessions_total' => $sessionsTotal,
            'sessions_completed' => $sessionsCompleted,
            'sessions_completion_pct' => $sessionsTotal > 0
                ? (int) round(($sessionsCompleted / $sessionsTotal) * 100)
                : 0,
            'attendance_marks' => $attendanceMarks,
            'attendance_present' => $attendancePresent,
            'attendance_present_pct' => $attendanceMarks > 0
                ? (int) round(($attendancePresent / $attendanceMarks) * 100)
                : 0,
            'assignments' => $assignments,
            'submissions' => $submissions,
            'homework_turn_in_pct' => $assignments > 0
                ? (int) min(100, round(($submissions / $assignments) * 100))
                : 0,
            'open_tickets' => SupportTicket::query()->whereIn('status', ['open', 'in_progress'])->count(),
            'active_teachers' => User::query()->where('role', Role::Teacher)->where('is_active', true)->count(),
            'active_students' => User::query()->where('role', Role::Student)->where('is_active', true)->count(),
        ];
    }

    /**
     * Attendance detail for student-only, course-only, or both (both = intersection).
     *
     * @return array{
     *     label: string,
     *     student: ?array{id: int, name: string},
     *     course: ?array{id: int, title: string},
     *     present: int,
     *     absent: int,
     *     late: int,
     *     excused: int,
     *     total: int,
     *     present_pct: int,
     *     rows: list<array{session_id: int, title: string, course_title: ?string, student_name: ?string, starts_at: ?string, status: string, teacher_name: ?string}>
     * }|null
     */
    protected function attendanceRecord(Carbon $from, Carbon $to, ?int $studentId, ?int $courseId): ?array
    {
        $student = null;
        if ($studentId !== null) {
            $student = User::query()
                ->whereKey($studentId)
                ->where('role', Role::Student)
                ->where('is_active', true)
                ->first(['id', 'name']);

            if (! $student) {
                return null;
            }
        }

        $course = null;
        if ($courseId !== null) {
            $course = Course::query()->whereKey($courseId)->first(['id', 'title']);

            if (! $course) {
                return null;
            }
        }

        $marks = SessionAttendance::query()
            ->select([
                'session_attendances.status',
                'session_attendances.class_session_id',
                'session_attendances.student_id',
                'students.name as student_name',
                'class_sessions.title',
                'class_sessions.starts_at',
                'courses.title as course_title',
                'teachers.name as teacher_name',
            ])
            ->join('class_sessions', 'class_sessions.id', '=', 'session_attendances.class_session_id')
            ->leftJoin('courses', 'courses.id', '=', 'class_sessions.course_id')
            ->leftJoin('users as teachers', 'teachers.id', '=', 'class_sessions.teacher_id')
            ->leftJoin('users as students', 'students.id', '=', 'session_attendances.student_id')
            ->whereBetween('class_sessions.starts_at', [$from, $to])
            ->when($studentId !== null, fn ($query) => $query->where('session_attendances.student_id', $studentId))
            ->when($courseId !== null, fn ($query) => $query->where('class_sessions.course_id', $courseId))
            ->orderByDesc('class_sessions.starts_at')
            ->orderBy('students.name')
            ->get();

        $present = $marks->where('status', 'present')->count();
        $absent = $marks->where('status', 'absent')->count();
        $late = $marks->where('status', 'late')->count();
        $excused = $marks->where('status', 'excused')->count();
        $total = $marks->count();

        $labelParts = array_values(array_filter([
            $student?->name,
            $course?->title,
        ]));

        return [
            'label' => implode(' · ', $labelParts) ?: 'Attendance',
            'student' => $student ? [
                'id' => $student->id,
                'name' => $student->name,
            ] : null,
            'course' => $course ? [
                'id' => $course->id,
                'title' => $course->title,
            ] : null,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'excused' => $excused,
            'total' => $total,
            'present_pct' => $total > 0 ? (int) round(($present / $total) * 100) : 0,
            'rows' => $marks->map(fn ($row) => [
                'session_id' => (int) $row->class_session_id,
                'title' => (string) $row->title,
                'course_title' => $row->course_title ? (string) $row->course_title : null,
                'student_name' => $row->student_name ? (string) $row->student_name : null,
                'starts_at' => $row->starts_at
                    ? Carbon::parse($row->starts_at)->toIso8601String()
                    : null,
                'status' => (string) $row->status,
                'teacher_name' => $row->teacher_name ? (string) $row->teacher_name : null,
            ])->values()->all(),
        ];
    }
}
