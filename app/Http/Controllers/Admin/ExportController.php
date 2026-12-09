<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminRole;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\EnrollmentRequest;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DataExportService;
use App\Services\RegistrationCatalogService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request, DataExportService $exports, AuditLogger $audit): Response|StreamedResponse
    {
        abort_unless($request->user()?->canExportData(), 403);

        $resource = $request->string('resource')->toString();
        $format = $request->string('format')->toString() ?: 'csv';

        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        [$filename, $title, $headers, $rows] = match ($resource) {
            'users' => $this->users($request),
            'sessions' => $this->sessions($request),
            'teacher-applications' => $this->applications($request, Role::Teacher),
            'student-applications' => $this->applications($request, Role::Student),
            'enrollments' => $this->enrollments($request),
            'reports' => $this->reports($request),
            default => abort(404),
        };

        $audit->log($request->user(), 'export.'.$resource, null, [
            'format' => $format,
            'row_count' => count($rows),
            'filters' => collect($request->query())->except(['resource', 'format'])->all(),
        ]);

        if ($format === 'pdf') {
            return $exports->pdf($filename.'.pdf', $title, $headers, $rows);
        }

        return $exports->csv($filename.'.csv', $headers, $rows);
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|null>>}
     */
    protected function users(Request $request): array
    {
        // Match Accounts directory: teachers, students, Support Staff — never Super Admins.
        $query = User::query()
            ->where(function ($builder): void {
                $builder->whereIn('role', [Role::Teacher, Role::Student])
                    ->orWhere(function ($adminQuery): void {
                        $adminQuery->where('role', Role::Admin)
                            ->where('admin_role', AdminRole::Support);
                    });
            })
            ->orderBy('name');

        if ($role = $request->string('role')->toString()) {
            $query->where('role', $role);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $rows = $query->get()->map(fn (User $user) => [
            (string) $user->id,
            $user->name,
            $user->email,
            $user->role?->value,
            $user->admin_role?->value,
            $user->is_active ? 'yes' : 'no',
            $user->registration_status?->value,
            $user->created_at?->toDateTimeString(),
        ])->all();

        return [
            'users-export',
            'Users export',
            ['ID', 'Name', 'Email', 'Role', 'Admin role', 'Active', 'Registration', 'Created'],
            $rows,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|null>>}
     */
    protected function sessions(Request $request): array
    {
        $query = ClassSession::query()
            ->with(['course:id,title', 'teacher:id,name'])
            ->orderByDesc('starts_at');

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->integer('course_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('from')) {
            $query->where('starts_at', '>=', Carbon::parse($request->string('from')->toString())->startOfDay());
        }

        if ($request->filled('to')) {
            $query->where('starts_at', '<=', Carbon::parse($request->string('to')->toString())->endOfDay());
        }

        $rows = $query->get()->map(fn (ClassSession $session) => [
            (string) $session->id,
            $session->title,
            $session->course?->title,
            $session->teacher?->name,
            $session->status,
            $session->starts_at?->toDateTimeString(),
            $session->ends_at?->toDateTimeString(),
            $session->meet_link,
        ])->all();

        return [
            'sessions-export',
            'Sessions export',
            ['ID', 'Title', 'Course', 'Teacher', 'Status', 'Starts', 'Ends', 'Meet link'],
            $rows,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|null>>}
     */
    protected function applications(Request $request, Role $role): array
    {
        $catalogs = app(RegistrationCatalogService::class);

        $query = User::query()
            ->where('role', $role)
            ->whereNotNull('registration_status')
            ->orderByDesc('created_at');

        if ($role === Role::Student) {
            $query->with('registrationPreference');
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('registration_status', $status);
        }

        $users = $query->get();

        $studentSubjectLabels = collect();
        if ($role === Role::Student) {
            $subjectIds = $users
                ->flatMap(fn (User $user) => $user->registrationPreference?->subject_ids ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->filter()
                ->values()
                ->all();

            $studentSubjectLabels = RegistrationOption::query()
                ->whereIn('id', $subjectIds)
                ->pluck('label', 'id');
        }

        $rows = $users->map(function (User $user) use ($role, $catalogs, $studentSubjectLabels) {
            if ($role === Role::Teacher) {
                $subjects = implode(', ', $catalogs->labelsForValues(
                    RegistrationOptionGroup::KEY_SUBJECTS,
                    $user->decodedListField($user->subjects),
                    function (string $value) use ($user): ?string {
                        if ($value === 'other' && filled($user->subjects_other)) {
                            return 'Other: '.$user->subjects_other;
                        }

                        return null;
                    },
                ));
            } else {
                $subjects = collect($user->registrationPreference?->subject_ids ?? [])
                    ->map(fn ($id) => $studentSubjectLabels->get((int) $id))
                    ->filter()
                    ->implode(', ');
            }

            $row = [
                (string) $user->id,
                $user->name,
                $user->email,
                $user->registration_status?->value,
                $user->is_active ? 'yes' : 'no',
                $subjects !== '' ? $subjects : null,
                $user->created_at?->toDateTimeString(),
                $user->registration_reviewed_at?->toDateTimeString(),
            ];

            if ($role === Role::Teacher) {
                $row[] = $user->availabilityLabel();
            }

            return $row;
        })->all();

        $label = $role === Role::Teacher ? 'Teacher' : 'Student';
        $headers = ['ID', 'Name', 'Email', 'Status', 'Active', 'Subjects', 'Applied', 'Reviewed'];

        if ($role === Role::Teacher) {
            $headers[] = 'Availability';
        }

        return [
            strtolower($label).'-applications-export',
            $label.' applications export',
            $headers,
            $rows,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|null>>}
     */
    protected function enrollments(Request $request): array
    {
        $query = EnrollmentRequest::query()
            ->with('teacher:id,name')
            ->orderByDesc('created_at');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $rows = $query->get()->map(fn (EnrollmentRequest $row) => [
            (string) $row->id,
            $row->student_name,
            $row->contact_name,
            $row->email,
            $row->phone,
            $row->preferred_subject,
            $row->teacher?->name,
            $row->message,
            $row->status,
            $row->created_at?->toDateTimeString(),
        ])->all();

        return [
            'enrollments-export',
            'Enrollment requests export',
            ['ID', 'Student', 'Contact', 'Email', 'Phone', 'Subject', 'Teacher', 'Message', 'Status', 'Created'],
            $rows,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|null>>}
     */
    protected function reports(Request $request): array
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

        if ($studentId !== null || $courseId !== null) {
            return $this->attendanceRecordExport($from, $to, $studentId, $courseId);
        }

        $sessions = ClassSession::query()
            ->whereBetween('starts_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingTeachers = User::query()
            ->where('role', Role::Teacher)
            ->where('registration_status', RegistrationStatus::Pending)
            ->count();

        $pendingStudents = User::query()
            ->where('role', Role::Student)
            ->where('registration_status', RegistrationStatus::Pending)
            ->count();

        $rows = [
            ['Sessions scheduled', (string) ($sessions['scheduled'] ?? 0)],
            ['Sessions completed', (string) ($sessions['completed'] ?? 0)],
            ['Sessions cancelled', (string) ($sessions['cancelled'] ?? 0)],
            ['Pending teacher applications', (string) $pendingTeachers],
            ['Pending student applications', (string) $pendingStudents],
            ['Active students', (string) User::query()->where('role', Role::Student)->where('is_active', true)->count()],
            ['Active teachers', (string) User::query()->where('role', Role::Teacher)->where('is_active', true)->count()],
            ['Range start', $from->toDateTimeString()],
            ['Range end', $to->toDateTimeString()],
        ];

        return [
            'reports-summary-export',
            'Reports summary export',
            ['Metric', 'Value'],
            $rows,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<string|null>>}
     */
    protected function attendanceRecordExport(Carbon $from, Carbon $to, ?int $studentId, ?int $courseId): array
    {
        $student = $studentId !== null
            ? User::query()->whereKey($studentId)->where('role', Role::Student)->first(['id', 'name'])
            : null;
        $course = $courseId !== null
            ? Course::query()->whereKey($courseId)->first(['id', 'title'])
            : null;

        $includeStudentColumn = $studentId === null;

        $marks = SessionAttendance::query()
            ->select([
                'session_attendances.status',
                'class_sessions.title',
                'class_sessions.starts_at',
                'courses.title as course_title',
                'teachers.name as teacher_name',
                'students.name as student_name',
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

        $rows = $marks->map(function ($row) use ($includeStudentColumn) {
            $base = [
                $row->starts_at ? Carbon::parse($row->starts_at)->toDateTimeString() : null,
            ];

            if ($includeStudentColumn) {
                $base[] = $row->student_name ? (string) $row->student_name : null;
            }

            return [
                ...$base,
                $row->course_title ? (string) $row->course_title : null,
                (string) $row->title,
                $row->teacher_name ? (string) $row->teacher_name : null,
                (string) $row->status,
            ];
        })->all();

        $label = implode(' · ', array_values(array_filter([
            $student?->name,
            $course?->title,
        ]))) ?: 'attendance';

        $headers = $includeStudentColumn
            ? ['Date', 'Student', 'Course', 'Class', 'Teacher', 'Status']
            : ['Date', 'Course', 'Class', 'Teacher', 'Status'];

        return [
            'attendance-record-export',
            'Attendance record · '.$label,
            $headers,
            $rows,
        ];
    }
}
