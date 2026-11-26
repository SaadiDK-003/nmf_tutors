<?php

namespace App\Http\Requests\Teacher;

use App\Enums\SessionKind;
use App\Models\Course;
use App\Services\GoogleMeetService;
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
        return $this->user()?->isTeacher() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        if ((! is_string($title) || trim($title) === '') && $this->filled('course_id')) {
            $courseTitle = Course::query()
                ->whereKey($this->input('course_id'))
                ->where('teacher_id', $this->user()->id)
                ->value('title');

            $this->merge([
                'title' => filled($courseTitle) ? $courseTitle : 'Class',
            ]);
        }

        $this->merge([
            'session_kind' => SessionKind::Proper->value,
            'reuse_meet_link' => $this->boolean('reuse_meet_link'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_id' => [
                'required',
                Rule::exists('courses', 'id')->where('teacher_id', $this->user()->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'session_kind' => ['required', Rule::enum(SessionKind::class)],
            'meet_link' => MeetLink::nullableRules(),
            'reuse_meet_link' => ['sometimes', 'boolean'],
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
            'meet_link.required' => 'Paste a real Google Meet link, or enable reuse from this course’s locked link.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateScheduleWindow($validator);
            $this->validateMeetLinkAvailability($validator);
        });
    }

    protected function validateMeetLinkAvailability(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        if (filled($this->input('meet_link'))) {
            return;
        }

        if (app(GoogleMeetService::class)->isConfigured()) {
            return;
        }

        $courseId = (int) $this->input('course_id');
        $course = Course::query()
            ->whereKey($courseId)
            ->where('teacher_id', $this->user()->id)
            ->first();

        if ($course?->reuse_meet_link && filled($course->default_meet_link)) {
            return;
        }

        $validator->errors()->add(
            'meet_link',
            'Paste a real Google Meet link, or enable reuse from this course’s locked link.',
        );
    }
}
