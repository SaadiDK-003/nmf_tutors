<?php

namespace Tests\Feature;

use App\Services\GoogleMeetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleMeetOpenAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.refresh_token' => 'test-refresh',
            'services.google.access_token' => null,
        ]);
    }

    public function test_create_meeting_uses_meet_spaces_api_with_open_access(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test'], 200),
            'meet.googleapis.com/v2/spaces' => Http::response([
                'name' => 'spaces/abcSpaceId',
                'meetingUri' => 'https://meet.google.com/aaa-bbbb-ccc',
                'meetingCode' => 'aaa-bbbb-ccc',
                'config' => [
                    'accessType' => 'OPEN',
                    'entryPointAccess' => 'ALL',
                ],
            ], 200),
        ]);

        $result = app(GoogleMeetService::class)->createMeeting(
            'Test class',
            now()->addHour(),
            now()->addHours(2),
        );

        $this->assertSame('https://meet.google.com/aaa-bbbb-ccc', $result['meet_link']);
        $this->assertSame('aaa-bbbb-ccc', $result['meet_code']);
        $this->assertSame('spaces/abcSpaceId', $result['google_event_id']);
        $this->assertFalse($result['meet_is_demo']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://meet.googleapis.com/v2/spaces'
                && $request->method() === 'POST'
                && data_get($request->data(), 'config.accessType') === 'OPEN';
        });
    }

    public function test_create_meeting_patches_when_create_response_is_not_open(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'oauth2.googleapis.com/token')) {
                return Http::response(['access_token' => 'ya29.test'], 200);
            }

            if ($request->method() === 'POST' && $request->url() === 'https://meet.googleapis.com/v2/spaces') {
                return Http::response([
                    'name' => 'spaces/xyzSpaceId',
                    'meetingUri' => 'https://meet.google.com/xxx-yyyy-zzz',
                    'meetingCode' => 'xxx-yyyy-zzz',
                    'config' => ['accessType' => 'TRUSTED'],
                ], 200);
            }

            if ($request->method() === 'PATCH' && str_contains($request->url(), 'spaces/xyzSpaceId')) {
                return Http::response([
                    'name' => 'spaces/xyzSpaceId',
                    'meetingUri' => 'https://meet.google.com/xxx-yyyy-zzz',
                    'meetingCode' => 'xxx-yyyy-zzz',
                    'config' => ['accessType' => 'OPEN'],
                ], 200);
            }

            return Http::response(['error' => 'unexpected'], 500);
        });

        $result = app(GoogleMeetService::class)->createMeeting(
            'Test class',
            now()->addHour(),
            now()->addHours(2),
        );

        $this->assertSame('https://meet.google.com/xxx-yyyy-zzz', $result['meet_link']);
        $this->assertFalse($result['meet_is_demo']);

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), 'spaces/xyzSpaceId')
            && str_contains($request->url(), 'updateMask=config.accessType'));
    }

    public function test_ensure_open_access_patches_existing_space(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test'], 200),
            'meet.googleapis.com/v2/spaces/aaa-bbbb-ccc' => Http::response([
                'name' => 'spaces/realId',
                'meetingCode' => 'aaa-bbbb-ccc',
                'config' => ['accessType' => 'RESTRICTED'],
            ], 200),
            'meet.googleapis.com/v2/spaces/realId*' => Http::response([
                'name' => 'spaces/realId',
                'config' => ['accessType' => 'OPEN'],
            ], 200),
        ]);

        $ok = app(GoogleMeetService::class)->ensureOpenAccess('https://meet.google.com/aaa-bbbb-ccc');

        $this->assertTrue($ok);
        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), 'spaces/realId'));
    }

    public function test_ensure_open_access_returns_false_on_forbidden(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test'], 200),
            'meet.googleapis.com/v2/spaces/*' => Http::response(['error' => 'forbidden'], 403),
        ]);

        $ok = app(GoogleMeetService::class)->ensureOpenAccess('https://meet.google.com/aaa-bbbb-ccc');

        $this->assertFalse($ok);
    }

    public function test_unconfigured_create_returns_demo_link(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.refresh_token' => null,
            'services.google.access_token' => null,
        ]);

        Http::fake();

        $result = app(GoogleMeetService::class)->createMeeting(
            'Local demo',
            now()->addHour(),
            now()->addHours(2),
        );

        $this->assertTrue($result['meet_is_demo']);
        $this->assertStringStartsWith('https://meet.google.com/', $result['meet_link']);
        Http::assertNothingSent();
    }

    public function test_restrict_access_patches_existing_space_to_restricted(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.test'], 200),
            'meet.googleapis.com/v2/spaces/aaa-bbbb-ccc' => Http::response([
                'name' => 'spaces/realId',
                'meetingCode' => 'aaa-bbbb-ccc',
                'config' => ['accessType' => 'OPEN'],
            ], 200),
            'meet.googleapis.com/v2/spaces/realId*' => Http::response([
                'name' => 'spaces/realId',
                'config' => ['accessType' => 'RESTRICTED'],
            ], 200),
        ]);

        $ok = app(GoogleMeetService::class)->restrictAccess('https://meet.google.com/aaa-bbbb-ccc');

        $this->assertTrue($ok);
        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), 'spaces/realId')
            && data_get($request->data(), 'config.accessType') === 'RESTRICTED');
    }

    public function test_restrict_access_returns_false_when_unconfigured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.refresh_token' => null,
            'services.google.access_token' => null,
        ]);

        Http::fake();

        $ok = app(GoogleMeetService::class)->restrictAccess('https://meet.google.com/aaa-bbbb-ccc');

        $this->assertFalse($ok);
        Http::assertNothingSent();
    }
}
