<?php

namespace App\Models;

use Database\Factories\AssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'teacher_id',
    'course_id',
    'class_session_id',
    'student_ids',
    'title',
    'instructions',
    'subject',
    'attachment_path',
    'original_filename',
    'due_at',
    'status',
])]
class Assignment extends Model
{
    /** @use HasFactory<AssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'student_ids' => 'array',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /**
     * Targeted student ids. Empty means all enrolled students on the course.
     *
     * @return list<int>
     */
    public function targetedStudentIds(): array
    {
        if (! is_array($this->student_ids) || $this->student_ids === []) {
            return [];
        }

        return array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            $this->student_ids,
        )));
    }

    public function targetsAllCourseStudents(): bool
    {
        return $this->targetedStudentIds() === [];
    }

    /**
     * @return Collection<int, User>
     */
    public function assignedStudents(): Collection
    {
        $ids = $this->targetedStudentIds();

        if ($ids === []) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    /**
     * Students who should receive publish alerts for this assignment.
     *
     * @return Collection<int, User>
     */
    public function notifiableStudents(): Collection
    {
        $this->loadMissing('course.students');

        if ($this->targetsAllCourseStudents()) {
            return collect($this->course?->students ?? [])
                ->unique('id')
                ->values();
        }

        return $this->assignedStudents();
    }

    public function attachmentUrl(): ?string
    {
        return $this->attachment_path
            ? Storage::disk('public')->url($this->attachment_path)
            : null;
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $this->teacher_id === $user->id
                || ($this->course_id !== null && $user->taughtCourses()->whereKey($this->course_id)->exists());
        }

        if (! $user->isStudent() || $this->status === 'draft') {
            return false;
        }

        $targeted = $this->targetedStudentIds();

        if ($targeted !== []) {
            return in_array((int) $user->id, $targeted, true);
        }

        if ($this->course_id !== null) {
            return $user->enrolledCourses()->whereKey($this->course_id)->exists();
        }

        return false;
    }

    public function canManage(User $user): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $this->teacher_id === $user->id);
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }

    public function isOverdueFor(?User $user = null): bool
    {
        if (! $this->isPastDue() || $this->status !== 'published') {
            return false;
        }

        if ($user?->isStudent()) {
            if ($this->relationLoaded('submissions')) {
                return ! $this->submissions->contains(
                    fn (AssignmentSubmission $submission) => $submission->student_id === $user->id,
                );
            }

            return ! $this->submissions()->where('student_id', $user->id)->exists();
        }

        return true;
    }
}
