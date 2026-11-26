<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSessionProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $session = $this->route('session');

        if (! $user || ! $session) {
            return false;
        }

        return $user->isAdmin() || ($user->isTeacher() && $session->teacher_id === $user->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'topic_covered' => ['nullable', 'string', 'max:255'],
            'lesson_summary' => ['nullable', 'string', 'max:5000'],
            'tutor_feedback' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'in:scheduled,completed'],
        ];
    }
}
