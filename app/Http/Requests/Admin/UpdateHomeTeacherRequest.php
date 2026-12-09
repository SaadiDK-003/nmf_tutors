<?php

namespace App\Http\Requests\Admin;

use App\Models\HomeTeacher;
use App\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHomeTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageCms() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var HomeTeacher|null $homeTeacher */
        $homeTeacher = $this->route('homeTeacher');
        $creatingAccount = $this->boolean('create_account') && $homeTeacher?->user_id === null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'subjects' => ['nullable', 'string', 'max:160'],
            'qualifications' => ['nullable', 'string', 'max:5000'],
            'experience' => ['nullable', 'string', 'max:8000'],
            'photo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.UploadLimits::imageMaxKb()],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['sometimes', 'boolean'],
            'create_account' => ['sometimes', 'boolean'],
            'email' => [
                Rule::requiredIf(fn () => $creatingAccount),
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.max' => 'Photos must be 5MB or smaller.',
            'email.required' => 'Enter an email to create the portal account.',
            'email.unique' => 'That email is already used by another account.',
        ];
    }
}
