<?php

namespace App\Http\Requests;

use App\Models\ClassSession;
use App\Models\Course;
use App\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $assignment = $this->route('assignment');

        if (! $user || ! $assignment) {
            return false;
        }

        return $assignment->canManage($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'course_id' => $this->courseIdRules(),
            'class_session_id' => ['nullable', 'integer', 'exists:class_sessions,id'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', Rule::exists('users', 'id')->where('role', 'student')],
            'due_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['draft', 'published', 'closed'])],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,jpg,jpeg,png,webp', 'max:'.UploadLimits::documentMaxKb()],
        ];
    }

    public function prepareForValidation(): void
    {
        $studentIds = $this->input('student_ids', []);

        if (! is_array($studentIds)) {
            $studentIds = [];
        }

        $studentIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $studentIds),
            static fn (int $id): bool => $id > 0,
        )));

        $this->merge([
            'course_id' => $this->filled('course_id') ? $this->input('course_id') : null,
            'class_session_id' => $this->filled('class_session_id') ? $this->input('class_session_id') : null,
            'student_ids' => $studentIds,
            'due_at' => $this->filled('due_at') ? $this->input('due_at') : null,
            'instructions' => $this->filled('instructions') ? $this->input('instructions') : null,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $courseId = (int) $this->input('course_id');

            if ($courseId <= 0) {
                return;
            }

            $course = Course::query()->with('students:id')->find($courseId);

            if ($course === null) {
                return;
            }

            $enrolledIds = $course->students->pluck('id')->map(fn ($id) => (int) $id)->all();
            $studentIds = is_array($this->input('student_ids')) ? $this->input('student_ids') : [];

            foreach ($studentIds as $studentId) {
                if (! in_array((int) $studentId, $enrolledIds, true)) {
                    $validator->errors()->add('student_ids', 'Each selected student must be enrolled in the course.');
                    break;
                }
            }

            if (! $this->filled('class_session_id')) {
                return;
            }

            $sessionBelongs = ClassSession::query()
                ->whereKey((int) $this->input('class_session_id'))
                ->where('course_id', $courseId)
                ->exists();

            if (! $sessionBelongs) {
                $validator->errors()->add('class_session_id', 'Select a class session from the chosen course.');
            }
        });
    }

    /**
     * @return list<mixed>
     */
    private function courseIdRules(): array
    {
        $rules = ['required', 'integer'];

        if ($this->user()?->isTeacher()) {
            $rules[] = Rule::exists('courses', 'id')->where('teacher_id', $this->user()->id);
        } else {
            $rules[] = 'exists:courses,id';
        }

        return $rules;
    }
}
