<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssignmentFeedbackRequest;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\StoreAssignmentSubmissionRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\AssignmentNotifier;
use App\Support\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Assignment::query()
            ->with(['teacher:id,name', 'course:id,title'])
            ->withCount('submissions')
            ->when($user->isStudent(), function ($q) use ($user) {
                $q->with(['submissions' => fn ($s) => $s->where('student_id', $user->id)]);
            })
            ->orderByDesc('created_at');

        if ($user->isTeacher()) {
            $courseIds = $user->taughtCourses()->pluck('courses.id');
            $query->where(function ($q) use ($user, $courseIds) {
                $q->where('teacher_id', $user->id)
                    ->orWhereIn('course_id', $courseIds);
            });
        } elseif ($user->isStudent()) {
            $courseIds = $user->enrolledCourses()->pluck('courses.id');
            $query->where('status', '!=', 'draft')
                ->where(function ($q) use ($user, $courseIds) {
                    $q->where(function ($allCourse) use ($courseIds) {
                        $allCourse->whereIn('course_id', $courseIds)
                            ->where(function ($emptyTargets) {
                                $emptyTargets->whereNull('student_ids')
                                    ->orWhere('student_ids', '[]');
                            });
                    })->orWhereJsonContains('student_ids', $user->id)
                        ->orWhereJsonContains('student_ids', (string) $user->id);
                });
        }

        $assignments = $query->get()->map(function (Assignment $assignment) use ($user) {
            $mine = null;
            if ($user->isStudent()) {
                $submission = $assignment->submissions->first();
                $mine = $submission ? [
                    'id' => $submission->id,
                    'status' => $submission->status,
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                    'feedback' => $submission->feedback,
                ] : null;
            }

            return [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'status' => $assignment->status,
                'due_at' => $assignment->due_at?->toIso8601String(),
                'is_overdue' => $assignment->isOverdueFor($user),
                'teacher' => $assignment->teacher,
                'course' => $assignment->course,
                'assigned_to_label' => $this->assignedToLabel($assignment),
                'submissions_count' => $assignment->submissions_count,
                'my_submission' => $mine,
                'can_manage' => $assignment->canManage($user),
            ];
        });

        return Inertia::render('Assignments/Index', [
            'assignments' => $assignments,
            'courses' => $this->coursesForUser($user),
            'sessions' => $this->sessionsForUser($user),
            'canCreate' => $user->isAdmin() || $user->isTeacher(),
        ]);
    }

    public function show(Request $request, Assignment $assignment): Response
    {
        abort_unless($assignment->isVisibleTo($request->user()), 403);

        $user = $request->user();
        $assignment->load(['teacher:id,name', 'course:id,title', 'classSession']);

        $submissions = [];
        $mySubmission = null;

        if ($assignment->canManage($user) || $user->isAdmin()) {
            $submissions = $assignment->submissions()
                ->with('student:id,name,email')
                ->orderByDesc('submitted_at')
                ->get()
                ->map(fn (AssignmentSubmission $submission) => [
                    'id' => $submission->id,
                    'notes' => $submission->notes,
                    'status' => $submission->status,
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                    'is_late' => $assignment->due_at !== null
                        && $submission->submitted_at !== null
                        && $submission->submitted_at->gt($assignment->due_at),
                    'feedback' => $submission->feedback,
                    'feedback_at' => $submission->feedback_at?->toIso8601String(),
                    'file_url' => filled($submission->file_path)
                        ? route('assignments.submissions.download', [$assignment, $submission])
                        : null,
                    'original_filename' => $submission->original_filename,
                    'student' => $submission->student,
                ]);
        } elseif ($user->isStudent()) {
            $submission = $assignment->submissions()->where('student_id', $user->id)->first();
            if ($submission) {
                $mySubmission = [
                    'id' => $submission->id,
                    'notes' => $submission->notes,
                    'status' => $submission->status,
                    'submitted_at' => $submission->submitted_at?->toIso8601String(),
                    'is_late' => $assignment->due_at !== null
                        && $submission->submitted_at !== null
                        && $submission->submitted_at->gt($assignment->due_at),
                    'feedback' => $submission->feedback,
                    'feedback_at' => $submission->feedback_at?->toIso8601String(),
                    'file_url' => filled($submission->file_path)
                        ? route('assignments.submissions.download', [$assignment, $submission])
                        : null,
                    'original_filename' => $submission->original_filename,
                ];
            }
        }

        $session = $assignment->classSession;

        return Inertia::render('Assignments/Show', [
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'instructions' => $assignment->instructions,
                'status' => $assignment->status,
                'due_at' => $assignment->due_at?->toIso8601String(),
                'is_overdue' => $assignment->isOverdueFor($user),
                'is_past_due' => $assignment->isPastDue(),
                'attachment_url' => filled($assignment->attachment_path)
                    ? route('assignments.attachment.download', $assignment)
                    : null,
                'original_filename' => $assignment->original_filename,
                'teacher' => $assignment->teacher,
                'course' => $assignment->course,
                'assigned_to_label' => $this->assignedToLabel($assignment),
                'class_session' => $session ? [
                    'id' => $session->id,
                    'label' => $this->sessionLabel($session),
                ] : null,
                'can_manage' => $assignment->canManage($user),
                'can_submit' => $user->isStudent() && $assignment->status === 'published' && $assignment->isVisibleTo($user),
            ],
            'submissions' => $submissions,
            'mySubmission' => $mySubmission,
        ]);
    }

    public function store(StoreAssignmentRequest $request, AssignmentNotifier $notifier): RedirectResponse
    {
        $data = $this->payload($request->validated());
        $data['teacher_id'] = $request->user()->id;

        if ($request->user()->isAdmin() && $request->filled('course_id')) {
            $course = Course::query()->find($request->integer('course_id'));
            if ($course) {
                $data['teacher_id'] = $course->teacher_id;
            }
        }

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $data['attachment_path'] = PrivateFileStorage::store($file, 'assignments');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        $assignment = Assignment::query()->create($data);
        $notifier->notifyPublished($assignment);

        return redirect()
            ->route('assignments.show', $assignment)
            ->with('success', 'Assignment created.');
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment, AssignmentNotifier $notifier): RedirectResponse
    {
        $wasPublished = $assignment->status === 'published';
        $data = $this->payload($request->validated());

        if ($request->hasFile('attachment')) {
            PrivateFileStorage::delete($assignment->attachment_path);
            $file = $request->file('attachment');
            $data['attachment_path'] = PrivateFileStorage::store($file, 'assignments');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        $assignment->update($data);

        if (! $wasPublished && $assignment->status === 'published') {
            $notifier->notifyPublished($assignment->fresh());
        }

        return redirect()
            ->route('assignments.show', $assignment)
            ->with('success', 'Assignment updated.');
    }

    public function destroy(Request $request, Assignment $assignment): RedirectResponse
    {
        abort_unless($assignment->canManage($request->user()), 403);

        PrivateFileStorage::delete($assignment->attachment_path);

        $assignment->delete();

        return redirect()
            ->route('assignments.index')
            ->with('success', 'Assignment deleted.');
    }

    public function close(Request $request, Assignment $assignment): RedirectResponse
    {
        abort_unless($assignment->canManage($request->user()), 403);

        $assignment->update(['status' => 'closed']);

        return redirect()
            ->route('assignments.show', $assignment)
            ->with('success', 'Assignment closed. Students can no longer submit or update work.');
    }

    public function reopen(Request $request, Assignment $assignment, AssignmentNotifier $notifier): RedirectResponse
    {
        abort_unless($assignment->canManage($request->user()), 403);

        $wasPublished = $assignment->status === 'published';
        $assignment->update(['status' => 'published']);

        if (! $wasPublished) {
            $notifier->notifyPublished($assignment->fresh());
        }

        return redirect()
            ->route('assignments.show', $assignment)
            ->with('success', 'Assignment reopened. Students can submit again.');
    }

    public function submit(
        StoreAssignmentSubmissionRequest $request,
        Assignment $assignment,
        AssignmentNotifier $notifier,
    ): RedirectResponse {
        abort_unless($assignment->isVisibleTo($request->user()), 403);
        abort_unless($assignment->status === 'published', 422);

        $existing = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $request->user()->id)
            ->first();

        $notes = $request->input('notes');
        if ($existing !== null && blank($notes)) {
            $notes = $existing->notes;
        }

        $data = [
            'notes' => $notes,
            'status' => 'submitted',
            'feedback' => null,
            'feedback_at' => null,
            'graded_by' => null,
        ];

        // Keep the original hand-in time so an on-time submission stays on-time when edited later.
        if ($existing === null) {
            $data['submitted_at'] = now();
        }

        if ($request->hasFile('file')) {
            PrivateFileStorage::delete($existing?->file_path);
            $file = $request->file('file');
            $data['file_path'] = PrivateFileStorage::store($file, 'assignment-submissions');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        AssignmentSubmission::query()->updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $request->user()->id,
            ],
            $data,
        );

        $notifier->notifySubmitted($assignment, $request->user(), $existing !== null);

        return redirect()
            ->route('assignments.show', $assignment)
            ->with('success', 'Submission saved.');
    }

    public function feedback(
        StoreAssignmentFeedbackRequest $request,
        Assignment $assignment,
        AssignmentSubmission $submission,
        AssignmentNotifier $notifier,
    ): RedirectResponse {
        abort_unless($submission->assignment_id === $assignment->id, 404);

        $submission->update([
            'feedback' => $request->string('feedback')->toString(),
            'feedback_at' => now(),
            'graded_by' => $request->user()->id,
            'status' => 'returned',
        ]);

        $notifier->notifyFeedback($assignment, $submission->fresh());

        return back()->with('success', 'Feedback saved.');
    }

    public function downloadAttachment(Request $request, Assignment $assignment): StreamedResponse
    {
        abort_unless($assignment->isVisibleTo($request->user()) || $assignment->canManage($request->user()), 403);
        abort_unless(PrivateFileStorage::exists($assignment->attachment_path), 404);

        $filename = $assignment->original_filename ?: basename((string) $assignment->attachment_path);

        return PrivateFileStorage::download((string) $assignment->attachment_path, $filename);
    }

    public function downloadSubmission(
        Request $request,
        Assignment $assignment,
        AssignmentSubmission $submission,
    ): StreamedResponse {
        abort_unless($submission->assignment_id === $assignment->id, 404);

        $user = $request->user();
        $allowed = $assignment->canManage($user)
            || ($user->isStudent() && (int) $submission->student_id === (int) $user->id);

        abort_unless($allowed, 403);
        abort_unless(PrivateFileStorage::exists($submission->file_path), 404);

        $filename = $submission->original_filename ?: basename((string) $submission->file_path);

        return PrivateFileStorage::download((string) $submission->file_path, $filename);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        unset($data['attachment']);

        if (array_key_exists('student_ids', $data)) {
            $ids = is_array($data['student_ids']) ? array_values(array_unique(array_map('intval', $data['student_ids']))) : [];
            $data['student_ids'] = $ids === [] ? null : $ids;
        }

        $data['subject'] = null;

        return $data;
    }

    private function assignedToLabel(Assignment $assignment): string
    {
        if ($assignment->targetsAllCourseStudents()) {
            return 'All course students';
        }

        $names = $assignment->assignedStudents()->pluck('name')->all();

        if ($names === []) {
            return 'Selected students';
        }

        if (count($names) <= 3) {
            return implode(', ', $names);
        }

        return $names[0].', '.$names[1].' +'.(count($names) - 2).' more';
    }

    private function sessionLabel(ClassSession $session): string
    {
        $tz = config('app.timezone');
        $start = $session->starts_at->timezone($tz);
        $end = $session->ends_at->timezone($tz);

        return $start->format('D j M').' · '.$start->format('g:i A').'–'.$end->format('g:i A');
    }

    /**
     * @return list<array{id:int,title:string,students:list<array{id:int,name:string,email:?string}>}>
     */
    private function coursesForUser(User $user): array
    {
        $query = Course::query()
            ->with(['students:id,name,email'])
            ->orderBy('title');

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        return $query->get()->map(fn (Course $course) => [
            'id' => $course->id,
            'title' => $course->title,
            'students' => $course->students
                ->sortBy('name')
                ->values()
                ->map(fn (User $student) => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                ])
                ->all(),
        ])->all();
    }

    /**
     * @return list<array{id:int,course_id:?int,label:string}>
     */
    private function sessionsForUser(User $user): array
    {
        if ($user->isStudent()) {
            return [];
        }

        $query = ClassSession::query()->orderByDesc('starts_at');

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        return $query->limit(80)->get(['id', 'course_id', 'starts_at', 'ends_at'])
            ->map(fn (ClassSession $session) => [
                'id' => $session->id,
                'course_id' => $session->course_id,
                'label' => $this->sessionLabel($session),
            ])
            ->all();
    }
}
