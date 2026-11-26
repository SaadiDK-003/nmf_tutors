<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Http\Requests\Concerns\NormalizesEmailInput;
use App\Models\RegistrationLevel;
use App\Models\RegistrationProgramme;
use App\Models\User;
use App\Services\RegistrationFormService;
use App\Support\AvailabilityFormatter;
use App\Support\GeoDirectory;
use App\Support\PhoneNumber;
use App\Support\StudentApplicationDuplicate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStudentRegistrationRequest extends FormRequest
{
    use NormalizesEmailInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmailInput('email', 'notification_email');

        foreach (['subjects', 'tuition_support_types'] as $key) {
            $value = $this->input($key);
            if ($value === null) {
                continue;
            }
            if (! is_array($value)) {
                $this->merge([$key => array_values(array_filter([(string) $value]))]);
            }
        }

        $availability = $this->input('preferred_availability');
        if (is_string($availability) && $availability !== '') {
            $decoded = json_decode($availability, true);
            if (is_array($decoded)) {
                $this->merge(['preferred_availability' => $decoded]);
            }
        }

        $availability = AvailabilityFormatter::normalize($this->input('preferred_availability'));
        if ($availability !== []) {
            $this->merge([
                'preferred_availability' => $availability,
                'preferred_days' => collect($availability)->pluck('day')->unique()->values()->all(),
                'preferred_timing' => null,
            ]);
        }

        if ($this->boolean('level_other_selected') || filled($this->input('level_other'))) {
            $this->merge(['level_id' => null]);
        }

        $country = (string) $this->input('country', '');
        $city = (string) $this->input('city', '');
        $resolvedTimezone = GeoDirectory::resolveTimezone(
            $country,
            is_string($this->input('timezone')) ? $this->input('timezone') : null,
            $city,
        );
        if ($resolvedTimezone !== null) {
            $this->merge(['timezone' => $resolvedTimezone]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return app(RegistrationFormService::class)->validationRulesForRole(Role::Student->value);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $programmeId = (int) $this->input('programme_id');
            $levelId = (int) $this->input('level_id');
            $levelOther = trim((string) $this->input('level_other', ''));
            $wantsOtherLevel = $this->boolean('level_other_selected') || $levelOther !== '';

            if ($wantsOtherLevel) {
                if ($levelOther === '') {
                    $validator->errors()->add('level_other', 'Please describe the other class / level.');
                }
            } elseif ($levelId <= 0) {
                $validator->errors()->add('level_id', 'Please select a class / level.');
            } else {
                $level = RegistrationLevel::query()->find($levelId);
                if ($level && $programmeId > 0 && (int) $level->programme_id !== $programmeId) {
                    $validator->errors()->add('level_id', 'The selected class / level does not belong to that programme.');
                }
            }

            $subjects = $this->input('subjects', []);
            if (is_array($subjects) && in_array('other', $subjects, true) && blank($this->input('subjects_other'))) {
                $validator->errors()->add('subjects_other', 'Please describe the other subject.');
            }

            if ($programmeId > 0) {
                $programme = RegistrationProgramme::query()->find($programmeId);
                if ($programme && strcasecmp((string) $programme->name, 'Other') === 0 && blank($this->input('curriculum_other'))) {
                    $validator->errors()->add('curriculum_other', 'Please describe the other curriculum.');
                }
            }

            $slots = AvailabilityFormatter::normalize($this->input('preferred_availability'));
            if ($slots === []) {
                $validator->errors()->add('preferred_availability', 'Select at least one preferred day and time.');
            } else {
                foreach ($slots as $index => $slot) {
                    if (($slot['end'] ?? '') <= ($slot['start'] ?? '')) {
                        $validator->errors()->add(
                            "preferred_availability.{$index}.end",
                            'Each preferred end time must be after the start time.',
                        );
                    }
                }
            }

            $this->rejectDuplicateStudentApplication($validator);
        });
    }

    protected function rejectDuplicateStudentApplication(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['name', 'parent_whatsapp'])) {
            return;
        }

        $name = (string) $this->input('name');
        $email = strtolower(trim((string) $this->input('email', '')));
        $parentDigits = PhoneNumber::normalizeDigits(
            is_string($this->input('parent_whatsapp')) ? $this->input('parent_whatsapp') : null,
        );

        $students = User::query()
            ->where('role', Role::Student)
            ->whereNotNull('registration_status')
            ->get(['id', 'name', 'email', 'notification_email', 'parent_whatsapp']);

        $emailCollision = $students->first(function (User $user) use ($email): bool {
            if ($email === '') {
                return false;
            }

            $login = strtolower(trim((string) $user->email));
            $notify = strtolower(trim((string) $user->notification_email));

            return $login === $email || ($notify !== '' && $notify === $email);
        });

        $whatsappNameCollision = null;
        if (StudentApplicationDuplicate::normalizeName($name) !== '' && $parentDigits !== null) {
            $whatsappNameCollision = $students
                ->filter(fn (User $user) => filled($user->parent_whatsapp))
                ->first(function (User $user) use ($name, $parentDigits): bool {
                    return PhoneNumber::normalizeDigits($user->parent_whatsapp) === $parentDigits
                        && StudentApplicationDuplicate::namesLikelySame($user->name, $name);
                });
        }

        if ($emailCollision !== null && ! $validator->errors()->has('email')) {
            $validator->errors()->add(
                'email',
                'An application with this email already exists.',
            );
        }

        if (StudentApplicationDuplicate::normalizeName($name) === '' || $parentDigits === null) {
            return;
        }

        if ($whatsappNameCollision !== null) {
            $validator->errors()->add(
                'parent_whatsapp',
                'An application for this student with this parent WhatsApp already exists.',
            );
        }
    }
}
