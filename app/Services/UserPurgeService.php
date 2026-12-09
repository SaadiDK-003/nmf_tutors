<?php

namespace App\Services;

use App\Enums\CustomFieldType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CustomFieldValue;
use App\Models\LearningResource;
use App\Models\User;
use App\Support\PrivateFileStorage;
use Illuminate\Support\Facades\DB;

class UserPurgeService
{
    /**
     * Permanently delete a user and related private files / morph rows.
     * DB foreign keys cascade courses, enrollments, sessions, and related rows.
     *
     * @return array{name: string, email: string, role: string|null}
     */
    public function purge(User $user): array
    {
        $summary = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value ?? (is_string($user->role) ? $user->role : null),
        ];

        $filePaths = [];

        DB::transaction(function () use ($user, &$filePaths): void {
            $filePaths = $this->collectFilePaths($user);

            if ($user->isStudent()) {
                $this->scrubStudentIdsFromAssignments((int) $user->id);
            }

            $user->notifications()->delete();
            $user->tokens()->delete();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            CustomFieldValue::query()
                ->where('model_type', User::class)
                ->where('model_id', $user->id)
                ->delete();

            $user->delete();
        });

        foreach ($filePaths as $path) {
            PrivateFileStorage::delete($path);
        }

        return $summary;
    }

    /**
     * @return list<string>
     */
    protected function collectFilePaths(User $user): array
    {
        $paths = [];

        foreach (['cv_path', 'profile_photo_path'] as $attribute) {
            if (filled($user->{$attribute})) {
                $paths[] = (string) $user->{$attribute};
            }
        }

        $customFieldValues = CustomFieldValue::query()
            ->where('model_type', User::class)
            ->where('model_id', $user->id)
            ->with('field')
            ->get();

        foreach ($customFieldValues as $value) {
            if ($value->field?->type === CustomFieldType::File && filled($value->value)) {
                $paths[] = (string) $value->value;
            }
        }

        if ($user->isTeacher()) {
            $assignmentIds = Assignment::query()
                ->where('teacher_id', $user->id)
                ->pluck('id');

            $assignmentAttachments = Assignment::query()
                ->where('teacher_id', $user->id)
                ->whereNotNull('attachment_path')
                ->pluck('attachment_path');

            foreach ($assignmentAttachments as $path) {
                if (filled($path)) {
                    $paths[] = (string) $path;
                }
            }

            $submissionFiles = AssignmentSubmission::query()
                ->whereIn('assignment_id', $assignmentIds)
                ->whereNotNull('file_path')
                ->pluck('file_path');

            foreach ($submissionFiles as $path) {
                if (filled($path)) {
                    $paths[] = (string) $path;
                }
            }

            $resourceFiles = LearningResource::query()
                ->where('uploaded_by', $user->id)
                ->whereNotNull('file_path')
                ->pluck('file_path');

            foreach ($resourceFiles as $path) {
                if (filled($path)) {
                    $paths[] = (string) $path;
                }
            }
        }

        if ($user->isStudent()) {
            $submissionFiles = AssignmentSubmission::query()
                ->where('student_id', $user->id)
                ->whereNotNull('file_path')
                ->pluck('file_path');

            foreach ($submissionFiles as $path) {
                if (filled($path)) {
                    $paths[] = (string) $path;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    protected function scrubStudentIdsFromAssignments(int $studentId): void
    {
        Assignment::query()
            ->whereNotNull('student_ids')
            ->orderBy('id')
            ->chunkById(100, function ($assignments) use ($studentId): void {
                foreach ($assignments as $assignment) {
                    /** @var Assignment $assignment */
                    $ids = $assignment->targetedStudentIds();

                    if (! in_array($studentId, $ids, true)) {
                        continue;
                    }

                    $assignment->student_ids = array_values(array_filter(
                        $ids,
                        static fn (int $id): bool => $id !== $studentId,
                    ));
                    $assignment->save();
                }
            });
    }
}
