<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Http\Requests\Concerns\NormalizesEmailInput;
use App\Services\RegistrationFormService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTeacherRegistrationRequest extends FormRequest
{
    use NormalizesEmailInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput('email');

        $availability = $this->input('availability');

        if (is_string($availability) && $availability !== '') {
            $decoded = json_decode($availability, true);
            if (is_array($decoded)) {
                $this->merge(['availability' => $decoded]);
            }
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

        foreach (['agree_teacher_agreement', 'agree_no_private_solicitation', 'agree_info_accurate'] as $key) {
            if ($this->has($key)) {
                $this->merge([$key => filter_var($this->input($key), FILTER_VALIDATE_BOOLEAN) || $this->input($key) === 'on' || $this->input($key) === '1']);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return app(RegistrationFormService::class)->validationRulesForRole(Role::Teacher->value);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $slots = $this->input('availability', []);
            if (is_array($slots)) {
                foreach ($slots as $index => $slot) {
                    if (! is_array($slot)) {
                        continue;
                    }

                    $start = (string) ($slot['start'] ?? '');
                    $end = (string) ($slot['end'] ?? '');
                    if ($start !== '' && $end !== '' && $end <= $start) {
                        $validator->errors()->add(
                            "availability.{$index}.end",
                            'End time must be after the start time.',
                        );
                    }
                }
            }

            $subjects = $this->input('subjects', []);
            if (is_array($subjects) && in_array('other', $subjects, true) && blank($this->input('subjects_other'))) {
                $validator->errors()->add('subjects_other', 'Please describe the other subject.');
            }

            $curriculum = $this->input('curriculum_expertise', []);
            if (is_array($curriculum) && in_array('other', $curriculum, true) && blank($this->input('curriculum_other'))) {
                $validator->errors()->add('curriculum_other', 'Please describe the other curriculum.');
            }

            app(RegistrationFormService::class)->applyMonthlyCompensationValidation($validator);
        });
    }
}
