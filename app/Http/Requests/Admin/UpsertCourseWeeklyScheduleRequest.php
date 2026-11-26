<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use App\Services\StudentWeeklyScheduleConflictChecker;
use App\Services\TeacherWeeklyScheduleConflictChecker;
use App\Support\CourseWeeklyScheduleRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpsertCourseWeeklyScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $this->user()?->isAdmin() === true
            && $course instanceof Course
            && ($this->user()?->can('update', $course) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $prepared = CourseWeeklyScheduleRules::prepared(
            $this->input('time_slots'),
            $this->input('days_of_week', []),
            $this->boolean('is_active', true),
            $this->input('meet_link'),
            $this->input('start_time'),
            $this->input('end_time'),
        );

        $this->merge($prepared);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CourseWeeklyScheduleRules::fieldRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return CourseWeeklyScheduleRules::messages();
    }

    public function withValidator(Validator $validator): void
    {
        /** @var Course $course */
        $course = $this->route('course');
        CourseWeeklyScheduleRules::applyAfter($validator, $course instanceof Course ? $course : null);

        $validator->after(function (Validator $validator) use ($course): void {
            if (! $course instanceof Course) {
                return;
            }

            $data = $validator->getData();
            $isActive = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (! $isActive) {
                return;
            }

            $slots = (array) ($data['time_slots'] ?? []);
            $studentIds = $course->students()->pluck('users.id')->all();

            app(StudentWeeklyScheduleConflictChecker::class)->applyToValidator(
                $validator,
                $studentIds,
                $slots,
                $course->id,
                'time_slots',
                null,
            );

            app(TeacherWeeklyScheduleConflictChecker::class)->applyToValidator(
                $validator,
                $course->teacher_id ? (int) $course->teacher_id : null,
                $slots,
                $course->id,
                'time_slots',
                null,
            );
        });
    }
}
