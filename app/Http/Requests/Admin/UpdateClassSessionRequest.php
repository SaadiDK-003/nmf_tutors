<?php

namespace App\Http\Requests\Admin;

use App\Enums\SessionKind;
use App\Models\ClassSession;
use App\Models\Course;
use App\Support\MeetLink;
use App\Support\ValidatesClassSessionSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateClassSessionRequest extends FormRequest
{
    use ValidatesClassSessionSchedule;

    public function authorize(): bool
    {
        $session = $this->route('session');

        return $session instanceof ClassSession
            && ($this->user()?->can('update', $session) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $session = $this->route('session');
        $title = $this->input('title');

        if ((! is_string($title) || trim($title) === '') && $session instanceof ClassSession) {
            $courseTitle = $session->course?->title
                ?? Course::query()->whereKey($session->course_id)->value('title');

            $this->merge([
                'title' => filled($courseTitle) ? $courseTitle : ($session->title ?: 'Class'),
            ]);
        }

        $this->merge([
            'session_kind' => SessionKind::Proper->value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'meet_link' => MeetLink::nullableRules(),
            'status' => ['required', 'in:scheduled,cancelled,completed'],
            'session_kind' => ['required', Rule::enum(SessionKind::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_at.after' => 'End time must be after the start time.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var ClassSession $session */
            $session = $this->route('session');
            $this->validateScheduleWindow($validator, $session);
        });
    }
}
