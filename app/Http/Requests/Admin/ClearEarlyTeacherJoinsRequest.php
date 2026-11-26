<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ClearEarlyTeacherJoinsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessDeveloperPortal() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm' => ['required', 'accepted'],
        ];
    }
}
