<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeviceTokenApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register_and_update_device_token(): void
    {
        $student = User::factory()->student()->create();
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/device-tokens', [
            'token' => 'ExponentPushToken[abc123]',
            'platform' => 'android',
            'device_name' => 'Pixel Emulator',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Device token registered.');

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $student->id,
            'token' => 'ExponentPushToken[abc123]',
            'platform' => 'android',
            'device_name' => 'Pixel Emulator',
        ]);

        $this->postJson('/api/v1/device-tokens', [
            'token' => 'ExponentPushToken[abc123]',
            'platform' => 'android',
            'device_name' => 'Pixel Emulator 2',
        ])->assertOk();

        $this->assertSame(1, DeviceToken::query()->count());
        $this->assertDatabaseHas('device_tokens', [
            'token' => 'ExponentPushToken[abc123]',
            'device_name' => 'Pixel Emulator 2',
        ]);
    }

    public function test_student_can_delete_own_device_token(): void
    {
        $student = User::factory()->student()->create();
        DeviceToken::factory()->create([
            'user_id' => $student->id,
            'token' => 'ExponentPushToken[to-delete]',
        ]);

        Sanctum::actingAs($student);

        $this->deleteJson('/api/v1/device-tokens', [
            'token' => 'ExponentPushToken[to-delete]',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Device token removed.');

        $this->assertDatabaseMissing('device_tokens', [
            'token' => 'ExponentPushToken[to-delete]',
        ]);
    }

    public function test_teacher_can_register_device_token(): void
    {
        $teacher = User::factory()->teacher()->create();
        Sanctum::actingAs($teacher);

        $this->postJson('/api/v1/device-tokens', [
            'token' => 'ExponentPushToken[teacher]',
            'platform' => 'android',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Device token registered.');

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $teacher->id,
            'token' => 'ExponentPushToken[teacher]',
        ]);
    }
}
