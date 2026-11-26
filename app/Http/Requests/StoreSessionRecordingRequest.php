<?php

namespace App\Http\Requests;

use App\Models\ClassSession;
use Illuminate\Foundation\Http\FormRequest;

class StoreSessionRecordingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var ClassSession $session */
        $session = $this->route('session');

        if (! $user || ! $session instanceof ClassSession) {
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
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
        ];
    }
}
