<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentFeedbackRequest;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\AssignmentNotifier;
use App\Support\PrivateFileStorage;
use App\Support\UploadLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class AssignmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $courseIds = $user->taughtCourses()->pluck('courses.id');

        $assignments = Assignment::query()
            ->with(['teacher:id,name', 'course:id,title'])
            ->withCount('submissions')
            ->where(function ($q) use ($user, $courseIds) {
                $q->where('teacher_id', $user->id)
                    ->orWhereIn('course_id', $courseIds);
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Assignment $assignment) => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'status' => $assignment->status,
                'due_at' => $assignment->due_at?->toIso8601String(),
                'teacher' => $assignment->teacher?->only(['id', 'name']),
                'course' => $assignment->course?->only(['id', 'title']),
                'submissions_count' => $assignment->submissions_count,
                'can_manage' => $assignment->canManage($user),
            ])
            ->values();

        return response()->json([
            'assignments' => $assignments,
            'courses' => $this->coursesForTeacher($user),
            'sessions' => $this->sessionsForTeacher($user),
            'upload_limits' => [
                'document_max_kb' => UploadLimits::documentMaxKb(),
                'document_max_label' => UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()),
            ],
        ]);
    }

    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($assignment->canManage($user), 403);

        $assignment->load(['teacher:id,name', 'course:id,title', 'classSession']);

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
                    ? $this->signedSubmissionUrl($assignment, $submission)
                    : null,
                'original_filename' => $submission->original_filename,
                'student' => $submission->student?->only(['id', 'name', 'email']),
            ])
            ->values();

        return response()->json([
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'instructions' => $assignment->instructions,
                'status' => $assignment->status,
                'due_at' => $assignment->due_at?->toIso8601String(),
                'attachment_url' => filled($assignment->attachment_path)
                    ? $this->signedAttachmentUrl($assignment)
                    : null,
                'original_filename' => $assignment->original_filename,
                'teacher' => $assignment->teacher?->only(['id', 'name']),
                'course' => $assignment->course?->only(['id', 'title']),
                'class_session_id' => $assignment->class_session_id,
                'student_ids' => $assignment->student_ids ?? [],
                'can_manage' => true,
            ],
            'submissions' => $submissions,
            'courses' => $this->coursesForTeacher($user),
            'sessions' => $this->sessionsForTeacher($user),
        ]);
    }

    public function store(StoreAssignmentRequest $request, AssignmentNotifier $notifier): JsonResponse
    {
        $data = $this->payload($request->validated());
        $data['teacher_id'] = $request->user()->id;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $data['attachment_path'] = PrivateFileStorage::store($file, 'assignments');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        $assignment = Assignment::query()->create($data);
        $notifier->notifyPublished($assignment);

        return response()->json([
            'message' => 'Assignment created.',
            'assignment' => ['id' => $assignment->id],
        ], 201);
    }

    public function update(
        UpdateAssignmentRequest $request,
        Assignment $assignment,
        AssignmentNotifier $notifier,
    ): JsonResponse {
        abort_unless($assignment->canManage($request->user()), 403);

        $wasPublished = $assignment->status === 'published';
        $data = $this->payload($request->validated());

        if ($request->hasFile('attachment')) {
            PrivateFileStorage::delete($assignment->attachment_path);
            $file = $request->file('attachment');
            $data['attachment_path'] = PrivateFileStorage::store($file, 'assignments');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        $assignment->update($data);

        if (! $wasPublished && $assignment->fresh()->status === 'published') {
            $notifier->notifyPublished($assignment->fresh());
        }

        return response()->json([
            'message' => 'Assignment updated.',
            'assignment' => ['id' => $assignment->id],
        ]);
    }

    public function close(Request $request, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->canManage($request->user()), 403);

        $assignment->update(['status' => 'closed']);

        return response()->json([
            'message' => 'Assignment closed.',
            'assignment' => ['id' => $assignment->id, 'status' => 'closed'],
        ]);
    }

    public function reopen(Request $request, Assignment $assignment, AssignmentNotifier $notifier): JsonResponse
    {
        abort_unless($assignment->canManage($request->user()), 403);

        $wasPublished = $assignment->status === 'published';
        $assignment->update(['status' => 'published']);

        if (! $wasPublished) {
            $notifier->notifyPublished($assignment->fresh());
        }

        return response()->json([
            'message' => 'Assignment reopened.',
            'assignment' => ['id' => $assignment->id, 'status' => 'published'],
        ]);
    }

    public function feedback(
        StoreAssignmentFeedbackRequest $request,
        Assignment $assignment,
        AssignmentSubmission $submission,
        AssignmentNotifier $notifier,
    ): JsonResponse {
        abort_unless($submission->assignment_id === $assignment->id, 404);
        abort_unless($assignment->canManage($request->user()), 403);

        $submission->update([
            'feedback' => $request->string('feedback')->toString(),
            'feedback_at' => now(),
            'graded_by' => $request->user()->id,
            'status' => 'returned',
        ]);

        $notifier->notifyFeedback($assignment, $submission->fresh());

        return response()->json([
            'message' => 'Feedback saved.',
        ]);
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

    /**
     * @return list<array{id:int,title:string,students:list<array{id:int,name:string,email:?string}>}>
     */
    private function coursesForTeacher(User $user): array
    {
        return Course::query()
            ->with(['students:id,name,email'])
            ->where('teacher_id', $user->id)
            ->orderBy('title')
            ->get()
            ->map(fn (Course $course) => [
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
            ])
            ->all();
    }

    /**
     * @return list<array{id:int,course_id:?int,label:string}>
     */
    private function sessionsForTeacher(User $user): array
    {
        $tz = config('app.timezone');

        return ClassSession::query()
            ->where('teacher_id', $user->id)
            ->orderByDesc('starts_at')
            ->limit(80)
            ->get(['id', 'course_id', 'starts_at', 'ends_at'])
            ->map(function (ClassSession $session) use ($tz) {
                $start = $session->starts_at->timezone($tz);
                $end = $session->ends_at->timezone($tz);

                return [
                    'id' => $session->id,
                    'course_id' => $session->course_id,
                    'label' => $start->format('D j M').' · '.$start->format('g:i A').'–'.$end->format('g:i A'),
                ];
            })
            ->all();
    }

    private function signedAttachmentUrl(Assignment $assignment): string
    {
        return URL::temporarySignedRoute(
            'api.v1.assignments.attachment.download',
            now()->addMinutes(30),
            ['assignment' => $assignment->id],
        );
    }

    private function signedSubmissionUrl(Assignment $assignment, AssignmentSubmission $submission): string
    {
        return URL::temporarySignedRoute(
            'api.v1.assignments.submissions.download',
            now()->addMinutes(30),
            ['assignment' => $assignment->id, 'submission' => $submission->id],
        );
    }
}
