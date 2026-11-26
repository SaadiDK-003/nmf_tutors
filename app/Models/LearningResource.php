<?php

namespace App\Models;

use Database\Factories\LearningResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'uploaded_by',
    'course_id',
    'title',
    'type',
    'subject',
    'description',
    'file_path',
    'original_filename',
    'visibility',
    'is_published',
])]
class LearningResource extends Model
{
    /** @use HasFactory<LearningResourceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function fileUrl(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    /**
     * @param  Builder<LearningResource>  $query
     * @return Builder<LearningResource>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Resources the user may browse in the shared library (caller should also apply published()).
     *
     * @param  Builder<LearningResource>  $query
     * @return Builder<LearningResource>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isTeacher()) {
            return $query->where('uploaded_by', $user->id);
        }

        if ($user->isStudent()) {
            $courseIds = $user->enrolledCourses()->pluck('courses.id');

            return $query->where(function (Builder $builder) use ($courseIds): void {
                $builder->where('visibility', 'all_students')
                    ->orWhere(function (Builder $courseQuery) use ($courseIds): void {
                        $courseQuery->where('visibility', 'course')->whereIn('course_id', $courseIds);
                    });
            });
        }

        return $query->whereRaw('0 = 1');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'worksheet' => 'Worksheet',
            'notes' => 'Notes',
            'reference' => 'Reference',
            default => ucfirst((string) $this->type),
        };
    }

    public function visibilityLabel(): string
    {
        return match ($this->visibility) {
            'course' => 'Students in this course',
            'teachers' => 'Only me',
            'all_students' => 'All portal students/teachers',
            default => ucfirst((string) $this->visibility),
        };
    }

    public function isVisibleTo(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $this->is_published && $this->uploaded_by !== $user->id) {
            return false;
        }

        if ($this->uploaded_by === $user->id) {
            return true;
        }

        if ($user->isTeacher()) {
            return false;
        }

        return match ($this->visibility) {
            'all_students' => $user->isStudent(),
            'course' => $this->course_id !== null
                && $user->isStudent()
                && $user->enrolledCourses()->whereKey($this->course_id)->exists(),
            default => false,
        };
    }
}
