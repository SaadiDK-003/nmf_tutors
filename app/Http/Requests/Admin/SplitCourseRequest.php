<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Course;
use App\Support\CourseAssignmentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SplitCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'teacher_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', Role::Teacher->value)->where('is_active', 1),
            ],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                Rule::exists('users', 'id')->where('role', Role::Student->value)->where('is_active', 1),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $source = $this->route('course');
            if (! $source instanceof Course) {
                return;
            }

            $teacherId = (int) $this->input('teacher_id');
            /** @var list<int> $studentIds */
            $studentIds = array_map('intval', array_values(array_filter((array) $this->input('student_ids', []))));

            if ($teacherId === (int) $source->teacher_id) {
                $validator->errors()->add(
                    'teacher_id',
                    'Choose a different teacher than the one already teaching this course.',
                );
            }

            $title = CourseAssignmentValidator::normalizeTitle($source->title);

            $teacherAlreadyHasTitle = Course::query()
                ->where('teacher_id', $teacherId)
                ->whereRaw('LOWER(TRIM(title)) = ?', [$title])
                ->exists();

            if ($teacherAlreadyHasTitle) {
                $validator->errors()->add(
                    'teacher_id',
                    'That teacher already has a course with this title.',
                );
            }

            if ($studentIds === []) {
                return;
            }

            $alreadyOnSubject = Course::query()
                ->whereRaw('LOWER(TRIM(title)) = ?', [$title])
                ->whereHas('students', fn ($query) => $query->whereIn('users.id', $studentIds))
                ->with(['students:id,name'])
                ->get()
                ->flatMap(fn (Course $course) => $course->students)
                ->filter(fn ($student) => in_array((int) $student->id, $studentIds, true))
                ->unique('id')
                ->values();

            if ($alreadyOnSubject->isNotEmpty()) {
                $validator->errors()->add(
                    'student_ids',
                    'Already enrolled in this subject (left with their current teacher): '.$alreadyOnSubject->pluck('name')->implode(', ').'.',
                );
            }
        });
    }
}
