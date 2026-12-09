<?php

namespace App\Services;

use App\Models\CustomField;
use App\Models\RegistrationFormField;
use App\Models\RegistrationOptionGroup;
use App\Support\AvailabilityFormatter;
use App\Support\GeoDirectory;
use App\Support\UploadLimits;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegistrationFormService
{
    public function __construct(public RegistrationCatalogService $catalogs) {}

    /**
     * @return list<array{key: string, label: string, type: string, roles: list<string>, locked: bool, default_required: bool}>
     */
    public function systemFieldCatalog(): array
    {
        return [
            // Shared / teacher personal
            ['key' => 'name', 'label' => 'Full Name', 'type' => 'text', 'roles' => ['teacher', 'student'], 'locked' => false, 'default_required' => true],
            ['key' => 'phone', 'label' => 'Mobile Number', 'type' => 'tel', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'roles' => ['teacher', 'student'], 'locked' => true, 'default_required' => true],
            ['key' => 'city', 'label' => 'City', 'type' => 'city', 'roles' => ['teacher', 'student'], 'locked' => false, 'default_required' => true],
            ['key' => 'country', 'label' => 'Country', 'type' => 'country', 'roles' => ['teacher', 'student'], 'locked' => false, 'default_required' => true],
            ['key' => 'degree_title', 'label' => 'Degree Title / Specialisation', 'type' => 'text', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'cv', 'label' => 'Upload CV (PDF/DOCX)', 'type' => 'file', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'profile_photo', 'label' => 'Profile Photograph', 'type' => 'image', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            // Teacher teaching
            ['key' => 'subjects', 'label' => 'Teaching Subjects', 'type' => 'multi_select', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'qualifications', 'label' => 'Highest Academic Qualification', 'type' => 'searchable_dropdown', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'curriculum_expertise', 'label' => 'Curriculum Expertise', 'type' => 'multi_select', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'teaching_levels', 'label' => 'Grade / Teaching Level', 'type' => 'multi_select', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'experience', 'label' => 'Teaching Experience', 'type' => 'searchable_dropdown', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            ['key' => 'availability', 'label' => 'Availability', 'type' => 'availability', 'roles' => ['teacher'], 'locked' => false, 'default_required' => true],
            // payment_arrangement kept out of public teacher registration for now (misuse); admin profile can still set rates.
            ['key' => 'teacher_agreements', 'label' => 'Teacher Agreement', 'type' => 'teacher_agreements', 'roles' => ['teacher'], 'locked' => true, 'default_required' => true],
            // Student academic
            ['key' => 'programme', 'label' => 'Curriculum / Programme', 'type' => 'cascade_programme', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'class_level', 'label' => 'Class / Level', 'type' => 'cascade_level', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'student_subjects', 'label' => 'Subject(s)', 'type' => 'student_subjects', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            // Student personal / parent / tuition
            ['key' => 'age', 'label' => "Student's Age", 'type' => 'number', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'school_name', 'label' => 'School / College Name (optional)', 'type' => 'text', 'roles' => ['student'], 'locked' => false, 'default_required' => false],
            ['key' => 'parent_name', 'label' => 'Parent / Guardian Full Name', 'type' => 'text', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'parent_whatsapp', 'label' => 'Parent / Guardian WhatsApp Number', 'type' => 'tel', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'student_whatsapp', 'label' => "Student's WhatsApp / Contact Number (optional)", 'type' => 'tel', 'roles' => ['student'], 'locked' => false, 'default_required' => false],
            ['key' => 'alternate_contact', 'label' => 'Alternate Contact Number (optional)', 'type' => 'tel', 'roles' => ['student'], 'locked' => false, 'default_required' => false],
            ['key' => 'tuition_support_types', 'label' => 'Type of Academic Support', 'type' => 'multi_select', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'preferred_availability', 'label' => 'Preferred Days & Class Timing', 'type' => 'preferred_availability', 'roles' => ['student'], 'locked' => false, 'default_required' => true],
            ['key' => 'timezone', 'label' => 'Time Zone', 'type' => 'timezone_auto', 'roles' => ['student'], 'locked' => true, 'default_required' => true],
            ['key' => 'additional_requirements', 'label' => 'Additional Requirements / Message (optional)', 'type' => 'textarea', 'roles' => ['student'], 'locked' => false, 'default_required' => false],
        ];
    }

    public function ensureDefaults(): void
    {
        $this->catalogs->ensureDefaults();

        foreach (['teacher', 'student'] as $role) {
            $order = 0;
            $allowedKeys = collect($this->systemFieldCatalog())
                ->filter(fn (array $field) => in_array($role, $field['roles'], true))
                ->pluck('key')
                ->all();

            foreach ($this->systemFieldCatalog() as $field) {
                if (! in_array($role, $field['roles'], true)) {
                    continue;
                }

                RegistrationFormField::query()->updateOrCreate(
                    [
                        'role' => $role,
                        'system_key' => $field['key'],
                    ],
                    [
                        'source' => 'system',
                        'custom_field_id' => null,
                        'label_override' => null,
                        'is_visible' => true,
                        'is_required' => $field['default_required'],
                        'sort_order' => $order++,
                    ],
                );
            }

            // Hide leftover system rows (e.g. teacher/student password) that are no longer in the catalog for this role.
            RegistrationFormField::query()
                ->forRole($role)
                ->where('source', 'system')
                ->whereNotNull('system_key')
                ->whereNotIn('system_key', $allowedKeys)
                ->update([
                    'is_visible' => false,
                    'is_required' => false,
                ]);

            if ($role === 'student') {
                $this->syncStudentFieldOrder();
            }

            $existingCustomIds = RegistrationFormField::query()
                ->forRole($role)
                ->where('source', 'custom')
                ->pluck('custom_field_id')
                ->filter()
                ->all();

            $customFields = CustomField::query()
                ->active()
                ->forRole($role)
                ->ordered()
                ->whereNotIn('id', $existingCustomIds)
                ->get();

            foreach ($customFields as $customField) {
                RegistrationFormField::query()->create([
                    'role' => $role,
                    'source' => 'custom',
                    'system_key' => null,
                    'custom_field_id' => $customField->id,
                    'label_override' => null,
                    'is_visible' => true,
                    'is_required' => $customField->is_required,
                    'sort_order' => $order++,
                ]);
            }
        }
    }

    /**
     * @return Collection<int, RegistrationFormField>
     */
    public function fieldsForRole(string $role): Collection
    {
        // Avoid rewriting catalog/form defaults on every public form hit.
        // Fresh installs still bootstrap once when no system fields exist yet.
        $hasSystemFields = RegistrationFormField::query()
            ->forRole($role)
            ->where('source', 'system')
            ->exists();

        if (! $hasSystemFields) {
            $this->ensureDefaults();
        }

        return RegistrationFormField::query()
            ->forRole($role)
            ->with('customField')
            ->ordered()
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function adminPayload(string $role): array
    {
        return $this->fieldsForRole($role)
            ->map(fn (RegistrationFormField $field) => $this->toAdminArray($field))
            ->values()
            ->all();
    }

    /**
     * Visible fields for the public registration form.
     *
     * @return list<array<string, mixed>>
     */
    public function publicFields(string $role): array
    {
        return $this->fieldsForRole($role)
            ->filter(fn (RegistrationFormField $field) => $field->is_visible)
            ->filter(function (RegistrationFormField $field) {
                if ($field->source === 'custom') {
                    return $field->customField?->is_active ?? false;
                }

                return true;
            })
            ->map(fn (RegistrationFormField $field) => $this->toPublicArray($field))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function validationRulesForRole(string $role): array
    {
        $rules = [];

        foreach ($this->fieldsForRole($role)->filter(fn (RegistrationFormField $field) => $field->is_visible) as $field) {
            if ($field->source === 'system') {
                $rules = [
                    ...$rules,
                    ...$this->systemValidationRules($field, $role),
                ];

                continue;
            }

            $custom = $field->customField;
            if (! $custom || ! $custom->is_active) {
                continue;
            }

            $key = 'custom_fields.'.$custom->name;
            $fieldRules = [$field->is_required || $custom->is_required ? 'required' : 'nullable'];

            $fieldRules = match ($custom->type->value) {
                'email' => [...$fieldRules, 'email', 'max:255'],
                'phone' => [...$fieldRules, 'string', 'max:50'],
                'textarea', 'text' => [...$fieldRules, 'string', 'max:5000'],
                'checkbox' => [...$fieldRules, 'boolean'],
                'radio', 'dropdown' => [...$fieldRules, 'string', Rule::in($custom->options ?? [])],
                'file' => [...$fieldRules, 'file', 'max:'.UploadLimits::documentMaxKb()],
                default => [...$fieldRules, 'string', 'max:255'],
            };

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorder(string $role, array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            RegistrationFormField::query()
                ->forRole($role)
                ->whereKey($id)
                ->update(['sort_order' => $index]);
        }
    }

    public function attachCustomField(string $role, CustomField $customField, bool $required = false): RegistrationFormField
    {
        $max = (int) RegistrationFormField::query()->forRole($role)->max('sort_order');

        return RegistrationFormField::query()->firstOrCreate(
            [
                'role' => $role,
                'custom_field_id' => $customField->id,
            ],
            [
                'source' => 'custom',
                'system_key' => null,
                'is_visible' => true,
                'is_required' => $required || $customField->is_required,
                'sort_order' => $max + 1,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function toAdminArray(RegistrationFormField $field): array
    {
        $catalog = collect($this->systemFieldCatalog())
            ->filter(fn (array $item) => in_array($field->role, $item['roles'], true))
            ->keyBy('key');

        if ($field->source === 'system') {
            $meta = $catalog->get($field->system_key) ?? [];

            return [
                'id' => $field->id,
                'role' => $field->role,
                'source' => 'system',
                'system_key' => $field->system_key,
                'custom_field_id' => null,
                'label' => $field->label_override ?: $this->publicLabelFor($field, $meta['label'] ?? $field->system_key),
                'type' => $meta['type'] ?? 'text',
                'is_visible' => $field->is_visible,
                'is_required' => $field->is_required,
                'is_locked' => $field->isLockedSystemField(),
                'sort_order' => $field->sort_order,
            ];
        }

        $custom = $field->customField;

        return [
            'id' => $field->id,
            'role' => $field->role,
            'source' => 'custom',
            'system_key' => null,
            'custom_field_id' => $field->custom_field_id,
            'label' => $field->label_override ?: ($custom?->label ?? 'Custom field'),
            'type' => $custom?->type?->value ?? 'text',
            'custom_field' => $custom?->toAdminArray(),
            'is_visible' => $field->is_visible,
            'is_required' => $field->is_required,
            'is_locked' => false,
            'sort_order' => $field->sort_order,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function toPublicArray(RegistrationFormField $field): array
    {
        $base = $this->toAdminArray($field);

        if ($field->source === 'custom' && $field->customField) {
            return [
                ...$field->customField->toAdminArray(),
                'form_field_id' => $field->id,
                'source' => 'custom',
                'label' => $base['label'],
                'is_required' => $field->is_required || $field->customField->is_required,
                'input_name' => 'custom_fields['.$field->customField->name.']',
            ];
        }

        return [
            'form_field_id' => $field->id,
            'source' => 'system',
            'system_key' => $field->system_key,
            'name' => $field->system_key,
            'label' => $base['label'],
            'type' => $base['type'],
            'is_required' => $field->is_required || $field->isLockedSystemField(),
            'input_name' => $field->system_key,
        ];
    }

    protected function publicLabelFor(RegistrationFormField $field, string $fallback): string
    {
        if ($field->role === 'student' && $field->system_key === 'name') {
            return "Student's Full Name";
        }

        if ($field->role === 'student' && $field->system_key === 'email') {
            return 'Personal email';
        }

        return $fallback;
    }

    protected function syncStudentFieldOrder(): void
    {
        $order = [
            'programme',
            'class_level',
            'student_subjects',
            'name',
            'email',
            'age',
            'school_name',
            'country',
            'city',
            'parent_name',
            'parent_whatsapp',
            'student_whatsapp',
            'alternate_contact',
            'tuition_support_types',
            'preferred_availability',
            'timezone',
            'additional_requirements',
        ];

        foreach ($order as $index => $key) {
            RegistrationFormField::query()
                ->forRole('student')
                ->where('source', 'system')
                ->where('system_key', $key)
                ->update([
                    'sort_order' => $index,
                    'is_visible' => true,
                    'is_required' => collect($this->systemFieldCatalog())
                        ->firstWhere('key', $key)['default_required'] ?? false,
                ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function systemValidationRules(RegistrationFormField $field, string $role): array
    {
        $required = $field->is_required || $field->isLockedSystemField();
        $key = $field->system_key;

        if ($role === 'student') {
            $subjectValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_SUBJECTS);
            $tuitionValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_TUITION_SUPPORT);
            $dayValues = AvailabilityFormatter::DAY_ORDER;

            return match ($key) {
                'name' => ['name' => [$required ? 'required' : 'nullable', 'string', 'max:255']],
                'email' => [
                    'email' => [
                        'required',
                        'string',
                        'email',
                        'max:255',
                        Rule::unique('users', 'email'),
                        function (string $attribute, mixed $value, Closure $fail): void {
                            if (is_string($value) && str_ends_with(Str::lower($value), '@students.nmf.local')) {
                                $fail('Please use a personal email address.');
                            }
                        },
                    ],
                ],
                'programme' => [
                    'programme_id' => [$required ? 'required' : 'nullable', 'integer', 'exists:registration_programmes,id'],
                    'curriculum_other' => ['nullable', 'string', 'max:160'],
                ],
                'class_level' => [
                    'level_id' => ['nullable', 'integer', 'exists:registration_levels,id'],
                    'level_other' => ['nullable', 'string', 'max:160'],
                ],
                'student_subjects' => [
                    'subjects' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                    'subjects.*' => ['string', 'max:160', Rule::in($subjectValues)],
                    'subjects_other' => ['nullable', 'string', 'max:160'],
                ],
                'age' => ['age' => [$required ? 'required' : 'nullable', 'integer', 'min:4', 'max:100']],
                'school_name' => ['school_name' => ['nullable', 'string', 'max:255']],
                'country' => $this->countryValidationRules($required),
                'city' => $this->cityValidationRules($required),
                'parent_name' => ['parent_name' => [$required ? 'required' : 'nullable', 'string', 'max:255']],
                'parent_whatsapp' => ['parent_whatsapp' => [$required ? 'required' : 'nullable', 'string', 'max:50']],
                'student_whatsapp' => ['student_whatsapp' => ['nullable', 'string', 'max:50']],
                'alternate_contact' => ['alternate_contact' => ['nullable', 'string', 'max:50']],
                'tuition_support_types' => [
                    'tuition_support_types' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                    'tuition_support_types.*' => ['string', 'max:160', Rule::in($tuitionValues)],
                ],
                'preferred_availability' => [
                    'preferred_availability' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                    'preferred_availability.*.day' => ['required', 'string', Rule::in($dayValues)],
                    'preferred_availability.*.start' => ['required', 'date_format:H:i'],
                    'preferred_availability.*.end' => ['required', 'date_format:H:i'],
                ],
                'timezone' => [
                    'timezone' => [
                        $required ? 'required' : 'nullable',
                        'string',
                        'max:160',
                        function (string $attribute, mixed $value, Closure $fail): void {
                            if (! is_string($value) || $value === '' || ! GeoDirectory::isValidTimezone($value)) {
                                $fail('The selected time zone is invalid.');
                            }
                        },
                    ],
                ],
                'additional_requirements' => ['additional_requirements' => ['nullable', 'string', 'max:5000']],
                default => [],
            };
        }

        $subjectValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_SUBJECTS);
        $qualificationValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_QUALIFICATIONS);
        $experienceValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_EXPERIENCE);
        $curriculumValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE);
        $teachingLevelValues = $this->catalogs->optionValues(RegistrationOptionGroup::KEY_TEACHING_LEVELS);

        return match ($key) {
            'name' => ['name' => [$required ? 'required' : 'nullable', 'string', 'max:255']],
            'phone' => ['phone' => [$required ? 'required' : 'nullable', 'string', 'max:50']],
            'email' => ['email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')]],
            'city' => $this->cityValidationRules($required),
            'country' => $this->countryValidationRules($required),
            'degree_title' => ['degree_title' => [$required ? 'required' : 'nullable', 'string', 'max:255']],
            'cv' => [
                'cv' => [$required ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:'.UploadLimits::documentMaxKb()],
            ],
            'profile_photo' => [
                'profile_photo' => [$required ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.UploadLimits::imageMaxKb()],
            ],
            'subjects' => [
                'subjects' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                'subjects.*' => ['string', 'max:160', Rule::in($subjectValues)],
                'subjects_other' => ['nullable', 'string', 'max:160'],
            ],
            'qualifications' => [
                'qualifications' => [$required ? 'required' : 'nullable', 'string', 'max:160', Rule::in($qualificationValues)],
            ],
            'curriculum_expertise' => [
                'curriculum_expertise' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                'curriculum_expertise.*' => ['string', 'max:160', Rule::in($curriculumValues)],
                'curriculum_other' => ['nullable', 'string', 'max:160'],
            ],
            'teaching_levels' => [
                'teaching_levels' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                'teaching_levels.*' => ['string', 'max:160', Rule::in($teachingLevelValues)],
            ],
            'experience' => [
                'experience' => [$required ? 'required' : 'nullable', 'string', 'max:160', Rule::in($experienceValues)],
            ],
            'availability' => [
                'availability' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
                'availability.*.day' => ['required', 'string', Rule::in(AvailabilityFormatter::DAY_ORDER)],
                'availability.*.start' => ['required', 'date_format:H:i'],
                'availability.*.end' => ['required', 'date_format:H:i'],
            ],
            'payment_arrangement' => [
                'payment_arrangement' => [$required ? 'required' : 'nullable', 'string', Rule::in(['per_hour', 'monthly'])],
                'hourly_rate_pkr' => ['nullable', 'required_if:payment_arrangement,per_hour', 'integer', 'min:1', 'max:1000000'],
                'monthly_rate_8h_pkr' => ['nullable', 'integer', 'min:1', 'max:10000000'],
                'monthly_rate_12h_pkr' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            ],
            'teacher_agreements' => [
                'agree_teacher_agreement' => ['accepted'],
                'agree_no_private_solicitation' => ['accepted'],
                'agree_info_accurate' => ['accepted'],
            ],
            default => [],
        };
    }

    /**
     * When payment is monthly, require at least one of 8h or 12h compensation.
     */
    public function applyMonthlyCompensationValidation(Validator $validator): void
    {
        $data = $validator->getData();

        if (($data['payment_arrangement'] ?? null) !== 'monthly') {
            return;
        }

        if (filled($data['monthly_rate_8h_pkr'] ?? null) || filled($data['monthly_rate_12h_pkr'] ?? null)) {
            return;
        }

        $message = 'Enter a monthly amount for 8 hours, 12 hours, or both.';
        $validator->errors()->add('monthly_rate_8h_pkr', $message);
        $validator->errors()->add('monthly_rate_12h_pkr', $message);
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function countryValidationRules(bool $required): array
    {
        return [
            'country' => [
                $required ? 'required' : 'nullable',
                'string',
                'max:120',
                Rule::in(GeoDirectory::countries()),
            ],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function cityValidationRules(bool $required): array
    {
        return [
            'city' => [
                $required ? 'required' : 'nullable',
                'string',
                'max:120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $country = request()->string('country')->toString();

                    if ($country === '' || ! is_string($value) || ! GeoDirectory::isValidPair($country, $value)) {
                        $fail('The selected city is invalid for the chosen country.');
                    }
                },
            ],
        ];
    }
}
