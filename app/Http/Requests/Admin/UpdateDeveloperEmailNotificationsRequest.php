<?php

namespace App\Http\Requests\Admin;

use App\Services\EmailNotificationSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateDeveloperEmailNotificationsRequest extends FormRequest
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
            'toggles' => ['required', 'array'],
            'admin_alert_email' => ['required', 'email', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $toggles = $this->input('toggles');

            if (! is_array($toggles)) {
                return;
            }

            $allowed = array_keys(app(EmailNotificationSettings::class)->defaults());
            $unknown = array_diff(array_keys($toggles), $allowed);

            if ($unknown !== []) {
                $validator->errors()->add('toggles', 'Unknown email notification toggle keys were submitted.');
            }

            foreach ($toggles as $key => $value) {
                if (! is_bool($value) && ! in_array($value, [0, 1, '0', '1', true, false], true)) {
                    $validator->errors()->add('toggles', "Toggle [{$key}] must be a boolean.");
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $toggles = $this->input('toggles');

        if (is_array($toggles)) {
            $normalized = [];

            foreach ($toggles as $key => $value) {
                $normalized[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }

            $this->merge(['toggles' => $normalized]);
        }

        if ($this->has('admin_alert_email')) {
            $this->merge([
                'admin_alert_email' => strtolower(trim((string) $this->input('admin_alert_email'))),
            ]);
        }
    }
}
