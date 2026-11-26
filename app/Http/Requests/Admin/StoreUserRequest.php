<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Http\Requests\Concerns\NormalizesEmailInput;
use App\Services\CustomFieldService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    use NormalizesEmailInput;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput('email');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = (string) $this->input('role', Role::Student->value);
        $creatingSupport = $role === Role::Admin->value;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
            'admin_role' => [
                Rule::requiredIf($creatingSupport),
                'nullable',
                Rule::enum(AdminRole::class),
                Rule::in([AdminRole::Support->value]),
            ],
        ];

        // Developer accounts are CLI-only (nmf:create-developer), never from admin People UI.
        $rules['role'][] = Rule::notIn([Role::Developer->value]);

        if (! $creatingSupport) {
            $rules['role'][] = Rule::notIn([Role::Admin->value]);
            $rules = [
                ...$rules,
                ...app(CustomFieldService::class)->validationRulesForRole($role),
            ];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('role') !== Role::Admin->value) {
                return;
            }

            if (! $this->user()?->canManageStaff()) {
                $validator->errors()->add('role', 'Only Super Admins can create Support Staff accounts.');
            }

            if ($this->input('admin_role') !== AdminRole::Support->value) {
                $validator->errors()->add('admin_role', 'New admin accounts must be Support Staff.');
            }
        });
    }
}
