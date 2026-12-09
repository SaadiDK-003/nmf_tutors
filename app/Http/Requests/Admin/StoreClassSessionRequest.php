<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Enums\SessionKind;
use App\Models\Course;
use App\Support\MeetLink;
use App\Support\ValidatesClassSessionSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreClassSessionRequest extends FormRequest
{
    use ValidatesClassSessionSchedule;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        if ((! is_string($title) || trim($title) === '') && $this->filled('course_id')) {
            $courseTitle = Course::query()->whereKey($this->input('course_id'))->value('title');

            $this->merge([
                'title' => filled($courseTitle) ? $courseTitle : 'Class',
            ]);
        }

        $this->merge([
            'session_kind' => SessionKind::Proper->value,
            'reuse_meet_link' => $this->boolean('reuse_meet_link'),
            'confirm_same_day_makeup' => $this->boolean('confirm_same_day_makeup'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'meet_link' => MeetLink::nullableRules(),
            'reuse_meet_link' => ['sometimes', 'boolean'],
            'confirm_same_day_makeup' => ['sometimes', 'boolean'],
            'session_kind' => ['required', Rule::enum(SessionKind::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_at.after' => 'You cannot schedule a class that starts in the past.',
            'ends_at.after' => 'End time must be after the start time.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $courseId = $this->integer('course_id');
            if (! $courseId) {
                return;
            }

            $teacherActive = Course::query()
                ->whereKey($courseId)
                ->whereHas('teacher', fn ($q) => $q->where('role', Role::Teacher->value)->where('is_active', true))
                ->exists();

            if (! $teacherActive) {
                $validator->errors()->add('course_id', 'Selected course must have an active teacher.');

                return;
            }

            $this->validateScheduleWindow($validator);
        });
    }
}
