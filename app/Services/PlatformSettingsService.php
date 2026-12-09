<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Support\PublicMediaUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PlatformSettingsService
{
    public const CACHE_KEY = 'platform.settings.brand';

    /** @var list<int> */
    public const DOCUMENT_MAX_KB_OPTIONS = [5120, 10240, 15360, 20480];

    /** @var list<int> */
    public const DOCUMENT_MAX_MB_OPTIONS = [5, 10, 15, 20];

    public function current(): PlatformSetting
    {
        return PlatformSetting::query()->firstOrCreate([], $this->defaults());
    }

    /**
     * @return array{
     *     site_name: string,
     *     tagline: string|null,
     *     support_email: string|null,
     *     login_heading: string|null,
     *     login_subheading: string|null,
     *     footer_text: string|null,
     *     logo_url: string,
     *     favicon_url: string,
     *     has_custom_logo: bool,
     *     has_custom_favicon: bool,
     *     whatsapp_enabled: bool,
     *     whatsapp_phone: string|null,
     *     whatsapp_position: string,
     *     whatsapp_hover_text: string|null,
     *     whatsapp_default_message: string|null,
     *     meet_join_early_minutes: int,
     *     document_max_kb: int,
     *     document_max_mb: int,
     *     assistant_enabled: bool
     * }
     */
    public function brandPayload(): array
    {
        $payload = Cache::rememberForever(self::CACHE_KEY, function () {
            $settings = $this->current();
            $documentMaxKb = $this->normalizedDocumentMaxKb($settings->document_max_kb);

            return [
                'site_name' => $settings->site_name,
                'tagline' => $settings->tagline,
                'support_email' => $settings->support_email,
                'login_heading' => $settings->login_heading,
                'login_subheading' => $settings->login_subheading,
                'footer_text' => $settings->footer_text,
                'logo_url' => $settings->logoUrl(),
                'favicon_url' => $settings->faviconUrl(),
                'has_custom_logo' => filled($settings->logo_path),
                'has_custom_favicon' => filled($settings->favicon_path),
                'whatsapp_enabled' => (bool) $settings->whatsapp_enabled,
                'whatsapp_phone' => $settings->whatsapp_phone,
                'whatsapp_position' => in_array($settings->whatsapp_position, ['left', 'right'], true)
                    ? $settings->whatsapp_position
                    : 'right',
                'whatsapp_hover_text' => $settings->whatsapp_hover_text,
                'whatsapp_default_message' => $settings->whatsapp_default_message,
                'meet_join_early_minutes' => $this->normalizedEarlyMinutes($settings->meet_join_early_minutes),
                'document_max_kb' => $documentMaxKb,
                'document_max_mb' => intdiv($documentMaxKb, 1024),
                'assistant_enabled' => (bool) ($settings->assistant_enabled ?? true),
            ];
        });

        // Sanitize after cache so a stale absolute APP_URL (old staging host) cannot hang the browser.
        $payload['logo_url'] = PublicMediaUrl::path($payload['logo_url'] ?? null, '/logo.webp');
        $payload['favicon_url'] = PublicMediaUrl::path($payload['favicon_url'] ?? null, '/favicon.png');
        $payload['whatsapp_enabled'] = (bool) ($payload['whatsapp_enabled'] ?? false);
        $payload['whatsapp_phone'] = $payload['whatsapp_phone'] ?? null;
        $payload['whatsapp_position'] = in_array($payload['whatsapp_position'] ?? null, ['left', 'right'], true)
            ? $payload['whatsapp_position']
            : 'right';
        $payload['whatsapp_hover_text'] = $payload['whatsapp_hover_text'] ?? null;
        $payload['whatsapp_default_message'] = $payload['whatsapp_default_message'] ?? null;
        $payload['meet_join_early_minutes'] = $this->normalizedEarlyMinutes(
            $payload['meet_join_early_minutes'] ?? null,
        );
        $documentMaxKb = $this->normalizedDocumentMaxKb($payload['document_max_kb'] ?? null);
        $payload['document_max_kb'] = $documentMaxKb;
        $payload['document_max_mb'] = intdiv($documentMaxKb, 1024);
        $payload['assistant_enabled'] = (bool) ($payload['assistant_enabled'] ?? true);

        return $payload;
    }

    public function meetJoinEarlyMinutes(): int
    {
        return $this->normalizedEarlyMinutes($this->current()->meet_join_early_minutes);
    }

    public function documentMaxKb(): int
    {
        return $this->normalizedDocumentMaxKb($this->current()->document_max_kb);
    }

    public function normalizedEarlyMinutes(mixed $value): int
    {
        $fallback = (int) config('services.google.meet_join_early_minutes', 10);
        $minutes = is_numeric($value) ? (int) $value : $fallback;

        return max(1, min(10, $minutes));
    }

    public function normalizedDocumentMaxKb(mixed $value): int
    {
        $fallback = (int) config('nmf.uploads.document_max_kb', 10240);
        $kilobytes = is_numeric($value) ? (int) $value : $fallback;

        if (in_array($kilobytes, self::DOCUMENT_MAX_KB_OPTIONS, true)) {
            return $kilobytes;
        }

        if (in_array($fallback, self::DOCUMENT_MAX_KB_OPTIONS, true)) {
            return $fallback;
        }

        return 10240;
    }

    /**
     * @param  array{
     *     site_name: string,
     *     tagline?: string|null,
     *     support_email?: string|null,
     *     login_heading?: string|null,
     *     login_subheading?: string|null,
     *     footer_text?: string|null,
     *     whatsapp_enabled?: bool,
     *     whatsapp_phone?: string|null,
     *     whatsapp_position?: string,
     *     whatsapp_hover_text?: string|null,
     *     whatsapp_default_message?: string|null,
     *     meet_join_early_minutes?: int,
     *     document_max_kb?: int,
     *     assistant_enabled?: bool,
     *     remove_logo?: bool,
     *     remove_favicon?: bool
     * }  $data
     */
    public function update(
        array $data,
        ?UploadedFile $logo = null,
        ?UploadedFile $favicon = null,
    ): PlatformSetting {
        $settings = $this->current();

        $settings->fill([
            'site_name' => $data['site_name'],
            'tagline' => $data['tagline'] ?? null,
            'support_email' => $data['support_email'] ?? null,
            'login_heading' => $data['login_heading'] ?? null,
            'login_subheading' => $data['login_subheading'] ?? null,
            'footer_text' => $data['footer_text'] ?? null,
            'whatsapp_enabled' => (bool) ($data['whatsapp_enabled'] ?? false),
            'whatsapp_phone' => $data['whatsapp_phone'] ?? null,
            'whatsapp_position' => in_array($data['whatsapp_position'] ?? null, ['left', 'right'], true)
                ? $data['whatsapp_position']
                : 'right',
            'whatsapp_hover_text' => $data['whatsapp_hover_text'] ?? null,
            'whatsapp_default_message' => $data['whatsapp_default_message'] ?? null,
            'meet_join_early_minutes' => $this->normalizedEarlyMinutes(
                $data['meet_join_early_minutes'] ?? $settings->meet_join_early_minutes,
            ),
            'document_max_kb' => $this->normalizedDocumentMaxKb(
                array_key_exists('document_max_kb', $data)
                    ? $data['document_max_kb']
                    : $settings->document_max_kb,
            ),
            'assistant_enabled' => (bool) ($data['assistant_enabled'] ?? false),
        ]);

        if (! empty($data['remove_logo'])) {
            $this->deleteStoredFile($settings->logo_path);
            $settings->logo_path = null;
        }

        if (! empty($data['remove_favicon'])) {
            $this->deleteStoredFile($settings->favicon_path);
            $settings->favicon_path = null;
        }

        if ($logo !== null) {
            $this->deleteStoredFile($settings->logo_path);
            $settings->logo_path = app(StoreOptimizedImage::class)->store($logo, 'branding', 'public', 'logo');
        }

        if ($favicon !== null) {
            $this->deleteStoredFile($settings->favicon_path);
            $settings->favicon_path = app(StoreOptimizedImage::class)->store($favicon, 'branding', 'public', 'favicon');
        }

        $settings->save();
        $this->forgetCache();

        return $settings->fresh() ?? $settings;
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        // Clear the legacy model cache key that caused Incomplete_Class errors.
        Cache::forget('platform.settings.current');
    }

    /**
     * @return array<string, string|null|bool>
     */
    protected function defaults(): array
    {
        return [
            'site_name' => 'NMF Tutors',
            'tagline' => 'Live tutoring with clear schedules and focused learning.',
            'support_email' => null,
            'admin_alert_email' => AdminAlertNotifier::DEFAULT_ALERT_EMAIL,
            'login_heading' => 'Welcome back',
            'login_subheading' => 'Sign in to your classes, timetable, and alerts',
            'footer_text' => 'Where Learning Meets Success!',
            'logo_path' => null,
            'favicon_path' => null,
            'whatsapp_enabled' => false,
            'whatsapp_phone' => null,
            'whatsapp_position' => 'right',
            'whatsapp_hover_text' => 'Chat with us',
            'whatsapp_default_message' => 'Hi! I would like to know more about NMF Tutors.',
            'meet_join_early_minutes' => 10,
            'document_max_kb' => 10240,
            'assistant_enabled' => true,
        ];
    }

    protected function deleteStoredFile(?string $path): void
    {
        if (filled($path) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
