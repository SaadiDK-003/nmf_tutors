<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_ticket_and_admin_can_reply(): void
    {
        $teacher = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($teacher)
            ->post('/support', [
                'subject' => 'Meet link issue',
                'description' => 'Students cannot join the room.',
            ])
            ->assertRedirect();

        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertSame('open', $ticket->status);

        $this->actingAs($admin)
            ->get('/support/'.$ticket->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Support/Show', false));

        $this->actingAs($admin)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'We regenerated the Meet link.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);

        $this->actingAs($admin)
            ->put('/support/'.$ticket->id.'/status', [
                'status' => 'resolved',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'status' => 'resolved',
        ]);

        $this->assertDatabaseMissing('support_ticket_messages', [
            'support_ticket_id' => $ticket->id,
            'body' => 'Status changed to resolved.',
        ]);
    }

    public function test_automated_status_messages_are_hidden_from_conversation(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = SupportTicket::factory()->create([
            'assigned_admin_id' => $admin->id,
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'We are looking into this.',
            'is_internal' => false,
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'Status changed to resolved.',
            'is_internal' => true,
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'Status changed to in progress.',
            'is_internal' => true,
        ]);

        $this->actingAs($admin)
            ->get('/support/'.$ticket->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Support/Show', false)
                ->has('messages', 1)
                ->where('messages.0.body', 'We are looking into this.'));
    }

    public function test_teacher_cannot_view_another_teachers_ticket(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();
        $ticket = SupportTicket::factory()->create(['teacher_id' => $other->id]);

        $this->actingAs($teacher)
            ->get('/support/'.$ticket->id)
            ->assertForbidden();
    }

    public function test_teacher_cannot_reply_when_ticket_is_resolved(): void
    {
        $teacher = User::factory()->teacher()->create();
        $ticket = SupportTicket::factory()->resolved()->create([
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($teacher)
            ->get('/support/'.$ticket->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Support/Show', false)
                ->where('canReply', false)
                ->where('ticket.status', 'resolved'));

        $this->actingAs($teacher)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'Should not post on a resolved ticket.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('support_ticket_messages', [
            'support_ticket_id' => $ticket->id,
            'body' => 'Should not post on a resolved ticket.',
        ]);
    }

    public function test_teacher_can_reply_again_after_admin_reopens_ticket(): void
    {
        $teacher = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();
        $ticket = SupportTicket::factory()->resolved()->create([
            'teacher_id' => $teacher->id,
            'assigned_admin_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put('/support/'.$ticket->id.'/status', [
                'status' => 'open',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->resolved_at);

        $this->actingAs($teacher)
            ->get('/support/'.$ticket->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canReply', true));

        $this->actingAs($teacher)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'Thanks — still need help with this.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('support_ticket_messages', [
            'support_ticket_id' => $ticket->id,
            'user_id' => $teacher->id,
            'body' => 'Thanks — still need help with this.',
        ]);
    }

    public function test_admin_can_still_reply_on_resolved_ticket(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = SupportTicket::factory()->resolved()->create([
            'assigned_admin_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post('/support/'.$ticket->id.'/messages', [
                'body' => 'Internal follow-up note.',
                'is_internal' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('support_ticket_messages', [
            'support_ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'Internal follow-up note.',
            'is_internal' => true,
        ]);
    }
}
