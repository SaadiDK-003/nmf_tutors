<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Services\StudentWeeklyScheduleConflictChecker;
use App\Services\TeacherWeeklyScheduleConflictChecker;
use App\Support\CourseAssignmentValidator;
use App\Support\CourseWeeklyScheduleRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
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
        return array_merge([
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
        ], CourseWeeklyScheduleRules::fieldRules());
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
        CourseAssignmentValidator::apply($validator);
        CourseWeeklyScheduleRules::applyAfter($validator);

        $validator->after(function (Validator $validator): void {
            $data = $validator->getData();
            $isActive = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if (! $isActive) {
                return;
            }

            $slots = (array) ($data['time_slots'] ?? []);

            app(StudentWeeklyScheduleConflictChecker::class)->applyToValidator(
                $validator,
                (array) ($data['student_ids'] ?? []),
                $slots,
                null,
                'time_slots',
                'student_ids',
            );

            app(TeacherWeeklyScheduleConflictChecker::class)->applyToValidator(
                $validator,
                isset($data['teacher_id']) ? (int) $data['teacher_id'] : null,
                $slots,
                null,
                'time_slots',
                'teacher_id',
            );
        });
    }
}
