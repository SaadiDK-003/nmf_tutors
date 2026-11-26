<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketOpenedNotification;
use App\Notifications\SupportTicketReplyNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SupportTicketNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_are_notified_by_portal_and_email_when_ticket_opens(): void
    {
        Notification::fake();

        $teacher = User::factory()->teacher()->create(['name' => 'Amina Teacher']);
        $admin = User::factory()->admin()->create();
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($teacher)
            ->post('/support', [
                'subject' => 'Meet link issue',
                'description' => 'Students cannot join the room.',
            ])
            ->assertRedirect();

        $ticket = SupportTicket::query()->firstOrFail();

        Notification::assertSentTo($admin, SupportTicketOpenedNotification::class, function (SupportTicketOpenedNotification $notification, array $channels) use ($ticket) {
            $payload = $notification->toArray($ticket->teacher);

            return $notification->ticket->is($ticket)
                && $payload['type'] === 'support_ticket_opened'
                && $payload['action_url'] === '/support/'.$ticket->id
                && $channels === ['database'];
        });

        Notification::assertSentOnDemand(
            SupportTicketOpenedNotification::class,
            function (SupportTicketOpenedNotification $notification, array $channels) use ($ticket): bool {
                return $notification->ticket->is($ticket) && $channels === ['mail'];
            },
        );

        Notification::assertNotSentTo($inactiveAdmin, SupportTicketOpenedNotification::class);
        Notification::assertNotSentTo($teacher, SupportTicketOpenedNotification::class);
    }

    public function test_teacher_replies_upsert_into_one_portal_alert_with_count(): void
    {
        $teacher = User::factory()->teacher()->create();
        $assigned = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $ticket = SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'assigned_admin_id' => $assigned->id,
            'status' => 'in_progress',
            'subject' => 'Help regarding portal',
        ]);

        Notification::fake();

        $this->actingAs($teacher)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'First reply.',
            ])
            ->assertRedirect();

        Notification::assertSentOnDemand(SupportTicketReplyNotification::class);
        Notification::assertNotSentTo($assigned, SupportTicketReplyNotification::class);
        Notification::assertNotSentTo($otherAdmin, SupportTicketReplyNotification::class);

        $this->assertSame(1, $assigned->notifications()->count());
        $this->assertSame(1, $assigned->notifications()->first()->data['count']);

        Notification::fake();

        $this->actingAs($teacher)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'Second reply.',
            ])
            ->assertRedirect();

        Notification::assertSentOnDemand(SupportTicketReplyNotification::class);

        $this->assertSame(1, $assigned->fresh()->notifications()->count());
        $alert = $assigned->fresh()->notifications()->first();
        $this->assertSame(2, $alert->data['count']);
        $this->assertNull($alert->read_at);

        $this->actingAs($assigned)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('other', 1)
                ->where('other.0.type', 'support_ticket_reply')
                ->where('other.0.count', 2)
                ->where('other.0.title', 'Support ticket reply'));
    }

    public function test_admin_public_reply_notifies_teacher(): void
    {
        Notification::fake();

        $teacher = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();

        $ticket = SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'open',
        ]);

        $this->actingAs($admin)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'We regenerated the Meet link.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($teacher, SupportTicketReplyNotification::class);
        Notification::assertNotSentTo($admin, SupportTicketReplyNotification::class);
        $this->assertSame(1, $teacher->notifications()->count());
    }

    public function test_internal_admin_note_does_not_notify_teacher(): void
    {
        Notification::fake();

        $teacher = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();

        $ticket = SupportTicket::factory()->create([
            'teacher_id' => $teacher->id,
            'status' => 'in_progress',
            'assigned_admin_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'Internal note only.',
                'is_internal' => true,
            ])
            ->assertRedirect();

        Notification::assertNothingSent();
        $this->assertSame(0, $teacher->notifications()->count());
    }

    public function test_alerts_page_collapses_legacy_duplicate_support_replies(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = SupportTicket::factory()->create(['subject' => 'Help regarding portal']);

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SupportTicketReplyNotification::class,
            'data' => [
                'type' => 'support_ticket_reply',
                'title' => 'Support ticket reply',
                'body' => 'Amina Teacher replied · Help regarding portal.',
                'action_url' => '/support/'.$ticket->id,
                'action_label' => 'Open ticket',
                'support_ticket_id' => $ticket->id,
                'count' => 1,
            ],
            'read_at' => null,
        ]);

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SupportTicketReplyNotification::class,
            'data' => [
                'type' => 'support_ticket_reply',
                'title' => 'Support ticket reply',
                'body' => 'Amina Teacher replied · Help regarding portal.',
                'action_url' => '/support/'.$ticket->id,
                'action_label' => 'Open ticket',
                'support_ticket_id' => $ticket->id,
                'count' => 1,
            ],
            'read_at' => null,
        ]);

        $this->actingAs($admin)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('other', 1)
                ->where('other.0.count', 2)
                ->where('other.0.title', 'Support ticket reply'));
    }

    public function test_unread_alerts_appear_above_read_alerts(): void
    {
        $admin = User::factory()->admin()->create();

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SupportTicketOpenedNotification::class,
            'data' => [
                'type' => 'support_ticket_opened',
                'title' => 'Older read ticket',
                'body' => 'Already seen',
                'action_url' => '/support/1',
                'action_label' => 'Open ticket',
                'support_ticket_id' => 1,
                'count' => 1,
            ],
            'read_at' => now()->subHour(),
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SupportTicketOpenedNotification::class,
            'data' => [
                'type' => 'support_ticket_opened',
                'title' => 'Brand new ticket',
                'body' => 'Just arrived',
                'action_url' => '/support/2',
                'action_label' => 'Open ticket',
                'support_ticket_id' => 2,
                'count' => 1,
            ],
            'read_at' => null,
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($admin)
            ->get('/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index', false)
                ->has('other', 2)
                ->where('other.0.title', 'Brand new ticket')
                ->where('other.1.title', 'Older read ticket'));
    }
}
