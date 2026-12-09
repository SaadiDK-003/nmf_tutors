<?php

namespace App\Http\Requests\Admin;

use App\Services\PlatformSettingsService;
use App\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeveloperPlatformSettingsRequest extends FormRequest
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
            'site_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'login_heading' => ['nullable', 'string', 'max:120'],
            'login_subheading' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:180'],
            'whatsapp_enabled' => ['sometimes', 'boolean'],
            'whatsapp_phone' => [
                Rule::requiredIf(fn () => $this->boolean('whatsapp_enabled')),
                'nullable',
                'string',
                'max:32',
                'regex:/^\+?[0-9\s\-()]{7,32}$/',
            ],
            'whatsapp_position' => ['nullable', Rule::in(['left', 'right'])],
            'whatsapp_hover_text' => ['nullable', 'string', 'max:80'],
            'whatsapp_default_message' => ['nullable', 'string', 'max:500'],
            'meet_join_early_minutes' => ['required', 'integer', 'min:1', 'max:10'],
            'document_max_mb' => ['required', 'integer', Rule::in(PlatformSettingsService::DOCUMENT_MAX_MB_OPTIONS)],
            'document_max_kb' => ['required', 'integer', Rule::in(PlatformSettingsService::DOCUMENT_MAX_KB_OPTIONS)],
            'assistant_enabled' => ['sometimes', 'boolean'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.UploadLimits::logoMaxKb()],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,ico', 'max:'.UploadLimits::faviconMaxKb()],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp_phone.required' => 'Enter a WhatsApp number when the widget is enabled.',
            'whatsapp_phone.regex' => 'Use a valid phone number with digits (optional + country code).',
            'document_max_mb.in' => 'Choose 5, 10, 15, or 20 MB for document uploads.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $early = $this->input('meet_join_early_minutes');
        $documentMb = $this->input('document_max_mb');
        $normalizedMb = is_numeric($documentMb) ? (int) $documentMb : 10;

        $this->merge([
            'remove_logo' => $this->boolean('remove_logo'),
            'remove_favicon' => $this->boolean('remove_favicon'),
            'whatsapp_enabled' => $this->boolean('whatsapp_enabled'),
            'assistant_enabled' => $this->boolean('assistant_enabled'),
            'meet_join_early_minutes' => is_numeric($early) ? (int) $early : 10,
            'document_max_mb' => $normalizedMb,
            'document_max_kb' => $normalizedMb * 1024,
        ]);
    }
}
