<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentSubmissionRequest;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Services\AssignmentNotifier;
use App\Support\PrivateFileStorage;
use App\Support\UploadLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $courseIds = $user->enrolledCourses()->pluck('courses.id');

        $assignments = Assignment::query()
            ->with(['teacher:id,name', 'course:id,title'])
            ->with(['submissions' => fn ($s) => $s->where('student_id', $user->id)])
            ->where('status', '!=', 'draft')
            ->where(function ($q) use ($user, $courseIds) {
                $q->where(function ($allCourse) use ($courseIds) {
                    $allCourse->whereIn('course_id', $courseIds)
                        ->where(function ($emptyTargets) {
                            $emptyTargets->whereNull('student_ids')
                                ->orWhere('student_ids', '[]');
                        });
                })->orWhereJsonContains('student_ids', $user->id)
                    ->orWhereJsonContains('student_ids', (string) $user->id);
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Assignment $assignment) use ($user) {
                $submission = $assignment->submissions->first();

                return [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'status' => $assignment->status,
                    'due_at' => $assignment->due_at?->toIso8601String(),
                    'is_overdue' => $assignment->isOverdueFor($user),
                    'teacher' => $assignment->teacher?->only(['id', 'name']),
                    'course' => $assignment->course?->only(['id', 'title']),
                    'my_submission' => $submission ? [
                        'id' => $submission->id,
                        'status' => $submission->status,
                        'submitted_at' => $submission->submitted_at?->toIso8601String(),
                        'feedback' => $submission->feedback,
                    ] : null,
                    'can_submit' => $assignment->status === 'published' && $assignment->isVisibleTo($user),
                ];
            })
            ->values();

        return response()->json([
            'assignments' => $assignments,
            'upload_limits' => [
                'document_max_kb' => UploadLimits::documentMaxKb(),
                'document_max_label' => UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()),
            ],
        ]);
    }

    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->isVisibleTo($request->user()), 403);

        /** @var User $user */
        $user = $request->user();
        $assignment->load(['teacher:id,name', 'course:id,title', 'classSession']);

        $mySubmission = null;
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
                    ? $this->signedSubmissionUrl($assignment, $submission)
                    : null,
                'original_filename' => $submission->original_filename,
            ];
        }

        return response()->json([
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'instructions' => $assignment->instructions,
                'status' => $assignment->status,
                'due_at' => $assignment->due_at?->toIso8601String(),
                'is_overdue' => $assignment->isOverdueFor($user),
                'is_past_due' => $assignment->isPastDue(),
                'attachment_url' => filled($assignment->attachment_path)
                    ? $this->signedAttachmentUrl($assignment)
                    : null,
                'original_filename' => $assignment->original_filename,
                'teacher' => $assignment->teacher?->only(['id', 'name']),
                'course' => $assignment->course?->only(['id', 'title']),
                'can_submit' => $user->isStudent() && $assignment->status === 'published' && $assignment->isVisibleTo($user),
            ],
            'my_submission' => $mySubmission,
            'upload_limits' => [
                'document_max_kb' => UploadLimits::documentMaxKb(),
                'document_max_label' => UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()),
            ],
        ]);
    }

    public function submit(
        StoreAssignmentSubmissionRequest $request,
        Assignment $assignment,
        AssignmentNotifier $notifier,
    ): JsonResponse {
        abort_unless($assignment->isVisibleTo($request->user()), 403);

        if ($assignment->status !== 'published') {
            return response()->json([
                'message' => 'This assignment is closed for submissions.',
            ], 422);
        }

        if (! $request->filled('notes') && ! $request->hasFile('file')) {
            $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
            $postMax = $this->iniSizeToBytes((string) ini_get('post_max_size'));
            if ($contentLength > 0 && $postMax > 0 && $contentLength > $postMax) {
                return response()->json([
                    'message' => 'Upload failed because the file is too large for the server.',
                    'errors' => [
                        'file' => ['This file is too large. Please choose a file smaller than '.UploadLimits::formatKilobytes(UploadLimits::documentMaxKb()).'.'],
                    ],
                ], 422);
            }
        }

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

        if ($existing === null) {
            $data['submitted_at'] = now();
        }

        if ($request->hasFile('file')) {
            PrivateFileStorage::delete($existing?->file_path);
            $file = $request->file('file');
            $data['file_path'] = PrivateFileStorage::store($file, 'assignment-submissions');
            $data['original_filename'] = $file->getClientOriginalName();
        }

        $submission = AssignmentSubmission::query()->updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $request->user()->id,
            ],
            $data,
        );

        $notifier->notifySubmitted($assignment, $request->user(), $existing !== null);

        return response()->json([
            'message' => 'Submission saved.',
            'submission' => [
                'id' => $submission->id,
                'notes' => $submission->notes,
                'status' => $submission->status,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
                'original_filename' => $submission->original_filename,
                'file_url' => filled($submission->file_path)
                    ? $this->signedSubmissionUrl($assignment, $submission)
                    : null,
            ],
        ]);
    }

    public function downloadAttachment(Request $request, Assignment $assignment): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless(PrivateFileStorage::exists($assignment->attachment_path), 404);

        $filename = $assignment->original_filename ?: basename((string) $assignment->attachment_path);

        return PrivateFileStorage::download((string) $assignment->attachment_path, $filename);
    }

    public function downloadSubmission(
        Request $request,
        Assignment $assignment,
        AssignmentSubmission $submission,
    ): StreamedResponse {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($submission->assignment_id === $assignment->id, 404);
        abort_unless(PrivateFileStorage::exists($submission->file_path), 404);

        $filename = $submission->original_filename ?: basename((string) $submission->file_path);

        return PrivateFileStorage::download((string) $submission->file_path, $filename);
    }

    protected function signedAttachmentUrl(Assignment $assignment): string
    {
        return URL::temporarySignedRoute(
            'api.v1.assignments.attachment.download',
            now()->addMinutes(30),
            ['assignment' => $assignment->id],
        );
    }

    protected function signedSubmissionUrl(Assignment $assignment, AssignmentSubmission $submission): string
    {
        return URL::temporarySignedRoute(
            'api.v1.assignments.submissions.download',
            now()->addMinutes(30),
            ['assignment' => $assignment->id, 'submission' => $submission->id],
        );
    }

    protected function iniSizeToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return (int) match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => (float) $value,
        };
    }
}
