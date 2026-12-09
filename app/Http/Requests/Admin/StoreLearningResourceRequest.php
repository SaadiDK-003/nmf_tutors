<?php

namespace App\Http\Requests\Admin;

use App\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLearningResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isTeacher() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['worksheet', 'notes', 'reference'])],
            'description' => ['nullable', 'string', 'max:5000'],
            'course_id' => $this->courseIdRules(),
            'visibility' => ['required', Rule::in(['course', 'teachers'])],
            'is_published' => ['sometimes', 'boolean'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,jpg,jpeg,png,webp', 'max:'.UploadLimits::documentMaxKb()],
        ];
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'course_id' => $this->filled('course_id') ? $this->input('course_id') : null,
        ]);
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
