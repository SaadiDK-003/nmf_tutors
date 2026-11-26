<?php

namespace App\Http\Requests\Teacher;

use App\Models\ClassSession;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClassSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('session');

        return $session instanceof ClassSession
            && ($this->user()?->can('update', $session) ?? false);
    }

    /**
     * Teachers may only update lesson content / completion — not times or Meet.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:2000'],
            'topic_covered' => ['nullable', 'string', 'max:500'],
            'lesson_summary' => ['nullable', 'string', 'max:5000'],
            'tutor_feedback' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:scheduled,completed'],
        ];
    }
}
