<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleMeetService
{
    /**
     * Create a Google Meet room for a scheduled class.
     *
     * When Google credentials are configured, a Meet space is created via the
     * Meet REST API with accessType OPEN so anyone with the link can join
     * without knocking. Otherwise a demo Meet-style link is stored for local/dev.
     *
     * @return array{meet_link: string, meet_code: string, google_event_id: ?string, meet_is_demo: bool}
     */
    public function createMeeting(string $title, CarbonInterface $startsAt, CarbonInterface $endsAt, ?string $description = null): array
    {
        if ($this->isConfigured()) {
            return $this->createViaMeetSpacesApi();
        }

        return $this->createDemoMeeting();
    }

    /**
     * Local/testing-only Meet-style link when Google API is missing or fails.
     *
     * @return array{meet_link: string, meet_code: string, google_event_id: ?string, meet_is_demo: bool}
     */
    public function createDemoMeeting(): array
    {
        $code = $this->generateMeetCode();

        return [
            'meet_link' => "https://meet.google.com/{$code}",
            'meet_code' => $code,
            'google_event_id' => null,
            'meet_is_demo' => true,
        ];
    }

    public function isConfigured(): bool
    {
        return filled(config('services.google.access_token'))
            || (filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.refresh_token')));
    }

    /**
     * Ensure an existing Meet room allows anyone with the link to join without knocking.
     *
     * Uses GET spaces/{meetingCode} then PATCH config.accessType=OPEN when needed.
     * Returns false for rooms this OAuth account cannot manage (pasted third-party links).
     */
    public function ensureOpenAccess(string $meetLinkOrCode): bool
    {
        return $this->setSpaceAccessType($meetLinkOrCode, 'OPEN');
    }

    /**
     * Lock an existing Meet room so random guests cannot join freely (knock/invite only).
     *
     * Google Meet has no delete-space API; RESTRICTED is the practical invalidation.
     */
    public function restrictAccess(string $meetLinkOrCode): bool
    {
        return $this->setSpaceAccessType($meetLinkOrCode, 'RESTRICTED');
    }

    /**
     * @param  'OPEN'|'RESTRICTED'|'TRUSTED'  $accessType
     */
    protected function setSpaceAccessType(string $meetLinkOrCode, string $accessType): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $code = $this->extractMeetCode($meetLinkOrCode);

        if ($code === null) {
            return false;
        }

        $desired = strtoupper($accessType);

        try {
            $accessToken = $this->resolveAccessToken();
            $spaceName = 'spaces/'.$code;

            $get = Http::withToken($accessToken)
                ->connectTimeout(5)
                ->timeout(20)
                ->get('https://meet.googleapis.com/v2/'.$spaceName);

            if ($get->status() === 404 || $get->status() === 403) {
                Log::info('Google Meet accessType change skipped (not owned or missing).', [
                    'meet_code' => $code,
                    'desired' => $desired,
                    'status' => $get->status(),
                ]);

                return false;
            }

            if (! $get->successful()) {
                Log::warning('Google Meet accessType lookup failed.', [
                    'meet_code' => $code,
                    'desired' => $desired,
                    'status' => $get->status(),
                    'body' => $get->json(),
                ]);

                return false;
            }

            $payload = $get->json();
            $resourceName = (string) ($payload['name'] ?? $spaceName);

            if (strtoupper((string) data_get($payload, 'config.accessType')) === $desired) {
                return true;
            }

            $patched = $this->patchSpaceAccessType($accessToken, $resourceName, $desired);

            return $patched !== null;
        } catch (\Throwable $exception) {
            Log::warning('Google Meet accessType change failed.', [
                'meet_code' => $code,
                'desired' => $desired,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @return array{meet_link: string, meet_code: string, google_event_id: ?string, meet_is_demo: bool}
     */
    protected function createViaMeetSpacesApi(): array
    {
        $accessToken = $this->resolveAccessToken();

        $response = Http::withToken($accessToken)
            ->connectTimeout(5)
            ->timeout(20)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post('https://meet.googleapis.com/v2/spaces', [
                'config' => [
                    'accessType' => 'OPEN',
                    'entryPointAccess' => 'ALL',
                ],
            ]);

        if (! $response->successful()) {
            Log::error('Google Meet space creation failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException(
                'Unable to create Google Meet room. Enable Google Meet API and ensure the OAuth refresh token includes meetings.space.created and meetings.space.settings.',
            );
        }

        $payload = $response->json();
        $resourceName = (string) ($payload['name'] ?? '');
        $accessType = strtoupper((string) data_get($payload, 'config.accessType'));

        if ($accessType !== 'OPEN' && $resourceName !== '') {
            $patched = $this->patchSpaceAccessType($accessToken, $resourceName, 'OPEN');
            if ($patched !== null) {
                $payload = $patched;
            }
        }

        $meetLink = (string) ($payload['meetingUri'] ?? '');
        $meetCode = (string) ($payload['meetingCode'] ?? '');

        if ($meetLink === '' && $meetCode !== '') {
            $meetLink = 'https://meet.google.com/'.$meetCode;
        }

        if ($meetLink === '') {
            throw new RuntimeException('Google Meet space was created without a join link.');
        }

        if ($meetCode === '') {
            $meetCode = (string) Str::after($meetLink, 'meet.google.com/');
        }

        return [
            'meet_link' => $meetLink,
            'meet_code' => $meetCode,
            'google_event_id' => $resourceName !== '' ? $resourceName : null,
            'meet_is_demo' => false,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function patchSpaceAccessType(string $accessToken, string $spaceName, string $accessType): ?array
    {
        $name = Str::startsWith($spaceName, 'spaces/') ? $spaceName : 'spaces/'.$spaceName;

        $response = Http::withToken($accessToken)
            ->connectTimeout(5)
            ->timeout(20)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->patch('https://meet.googleapis.com/v2/'.$name.'?updateMask=config.accessType', [
                'config' => [
                    'accessType' => $accessType,
                ],
            ]);

        if (! $response->successful()) {
            Log::warning('Google Meet space accessType patch failed.', [
                'space' => $name,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return null;
        }

        return $response->json();
    }

    public function extractMeetCode(string $meetLinkOrCode): ?string
    {
        $value = trim($meetLinkOrCode);

        if ($value === '') {
            return null;
        }

        if (preg_match('#meet\.google\.com/([a-z0-9]{3}-[a-z0-9]{4}-[a-z0-9]{3})#i', $value, $matches) === 1) {
            return Str::lower($matches[1]);
        }

        if (preg_match('#^([a-z0-9]{3}-[a-z0-9]{4}-[a-z0-9]{3})$#i', $value, $matches) === 1) {
            return Str::lower($matches[1]);
        }

        return null;
    }

    protected function resolveAccessToken(): string
    {
        $direct = config('services.google.access_token');

        if (filled($direct)) {
            return $direct;
        }

        $response = Http::asForm()
            ->connectTimeout(5)
            ->timeout(20)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'refresh_token' => config('services.google.refresh_token'),
                'grant_type' => 'refresh_token',
            ]);

        if (! $response->successful() || blank($response->json('access_token'))) {
            throw new RuntimeException('Unable to refresh Google OAuth access token.');
        }

        return $response->json('access_token');
    }

    protected function generateMeetCode(): string
    {
        $segments = [
            Str::lower(Str::random(3)),
            Str::lower(Str::random(4)),
            Str::lower(Str::random(3)),
        ];

        return implode('-', $segments);
    }
}
