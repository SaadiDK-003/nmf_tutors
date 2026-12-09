<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Http\Requests\Concerns\NormalizesEmailInput;
use App\Models\RegistrationOptionGroup;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\RegistrationCatalogService;
use App\Services\RegistrationFormService;
use App\Support\UploadLimits;
use App\Support\ValidatesTeacherAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    use NormalizesEmailInput;
    use ValidatesTeacherAvailability;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');
        $role = (string) $this->input('role', $user->role->value);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'admin_role' => ['nullable', Rule::enum(AdminRole::class)],
        ];

        if ($user->isSupportStaff() || $role === Role::Admin->value) {
            return $rules;
        }

        $rules = [
            ...$rules,
            ...app(CustomFieldService::class)->validationRulesForRole($role, isUpdate: true),
        ];

        if ($role === Role::Teacher->value) {
            $catalogs = app(RegistrationCatalogService::class);
            $subjectValues = $catalogs->optionValues(RegistrationOptionGroup::KEY_SUBJECTS);
            $qualificationValues = $catalogs->optionValues(RegistrationOptionGroup::KEY_QUALIFICATIONS);
            $experienceValues = $catalogs->optionValues(RegistrationOptionGroup::KEY_EXPERIENCE);
            $curriculumValues = $catalogs->optionValues(RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE);
            $teachingLevelValues = $catalogs->optionValues(RegistrationOptionGroup::KEY_TEACHING_LEVELS);

            $rules = [
                ...$rules,
                ...$this->availabilityRules(required: false),
                'phone' => ['nullable', 'string', 'max:50'],
                'city' => ['nullable', 'string', 'max:120'],
                'country' => ['nullable', 'string', 'max:120'],
                'degree_title' => ['nullable', 'string', 'max:255'],
                'subjects' => ['nullable', 'array'],
                'subjects.*' => ['string', 'max:160', Rule::in($subjectValues)],
                'subjects_other' => ['nullable', 'string', 'max:160'],
                'qualifications' => ['nullable', 'string', 'max:160', Rule::in($qualificationValues)],
                'curriculum_expertise' => ['nullable', 'array'],
                'curriculum_expertise.*' => ['string', 'max:160', Rule::in($curriculumValues)],
                'curriculum_other' => ['nullable', 'string', 'max:160'],
                'teaching_levels' => ['nullable', 'array'],
                'teaching_levels.*' => ['string', 'max:160', Rule::in($teachingLevelValues)],
                'experience' => ['nullable', 'string', 'max:160', Rule::in($experienceValues)],
                'payment_arrangement' => ['nullable', 'string', Rule::in(['per_hour', 'monthly'])],
                'hourly_rate_pkr' => ['nullable', 'required_if:payment_arrangement,per_hour', 'integer', 'min:1', 'max:1000000'],
                'monthly_rate_8h_pkr' => ['nullable', 'integer', 'min:1', 'max:10000000'],
                'monthly_rate_12h_pkr' => ['nullable', 'integer', 'min:1', 'max:10000000'],
                'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:'.UploadLimits::documentMaxKb()],
                'profile_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.UploadLimits::imageMaxKb()],
            ];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput('email');
        $this->prepareAvailabilityInput();

        if ($this->has('is_active')) {
            $this->merge([
                'is_active' => filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false,
            ]);
        }

        foreach (['subjects', 'curriculum_expertise', 'teaching_levels'] as $key) {
            $value = $this->input($key);
            if ($value === null) {
                continue;
            }
            if (! is_array($value)) {
                $this->merge([$key => array_values(array_filter([(string) $value]))]);
            }
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var User $target */
            $target = $this->route('user');
            $actor = $this->user();

            if ($target->isAdmin()) {
                if (! $actor?->canManageStaff()) {
                    $validator->errors()->add('role', 'Only Super Admins can update staff accounts.');

                    return;
                }

                if ($target->isSuperAdmin() && ! $target->is($actor)) {
                    $validator->errors()->add('role', 'Other Super Admin accounts cannot be edited here.');
                }

                if ($this->input('role') !== Role::Admin->value) {
                    $validator->errors()->add('role', 'Staff accounts must remain admins.');
                }

                if ($this->input('admin_role') && $this->input('admin_role') !== AdminRole::Support->value && ! $target->is($actor)) {
                    $validator->errors()->add('admin_role', 'Staff type can only be Support Staff from this screen.');
                }

                return;
            }

            // Never promote teachers/students to admin via update (create Support Staff instead).
            if ($this->input('role') === Role::Admin->value) {
                $validator->errors()->add('role', 'Cannot promote accounts to admin here. Create a Support Staff account instead.');
            }

            $role = (string) $this->input('role', $target->role->value);
            if ($role === Role::Teacher->value && $this->has('availability')) {
                $this->validateAvailabilitySlotOrder($validator);
            }

            if ($role === Role::Teacher->value) {
                $subjects = $this->input('subjects', []);
                if (is_array($subjects) && in_array('other', $subjects, true) && blank($this->input('subjects_other'))) {
                    $validator->errors()->add('subjects_other', 'Please describe the other subject.');
                }

                $curriculum = $this->input('curriculum_expertise', []);
                if (is_array($curriculum) && in_array('other', $curriculum, true) && blank($this->input('curriculum_other'))) {
                    $validator->errors()->add('curriculum_other', 'Please describe the other curriculum.');
                }

                app(RegistrationFormService::class)->applyMonthlyCompensationValidation($validator);
            }
        });
    }
}
