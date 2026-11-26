<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Course;
use App\Services\StudentWeeklyScheduleConflictChecker;
use App\Services\TeacherWeeklyScheduleConflictChecker;
use App\Support\CourseAssignmentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCourseRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'teacher_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', Role::Teacher->value)->where('is_active', 1),
            ],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => [
                Rule::exists('users', 'id')->where('role', Role::Student->value)->where('is_active', 1),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $course = $this->route('course');
        $ignoreId = $course instanceof Course ? $course->id : null;

        CourseAssignmentValidator::apply($validator, $ignoreId);

        $validator->after(function (Validator $validator) use ($course, $ignoreId): void {
            if (! $course instanceof Course) {
                return;
            }

            $studentChecker = app(StudentWeeklyScheduleConflictChecker::class);
            $slots = $studentChecker->activeSlotsForCourse($course);

            if ($slots === []) {
                return;
            }

            $data = $validator->getData();

            $studentChecker->applyToValidator(
                $validator,
                (array) ($data['student_ids'] ?? []),
                $slots,
                $ignoreId,
                'student_ids',
                null,
            );

            app(TeacherWeeklyScheduleConflictChecker::class)->applyToValidator(
                $validator,
                isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                $slots,
                $ignoreId,
                'teacher_id',
                null,
            );
        });
    }
}
