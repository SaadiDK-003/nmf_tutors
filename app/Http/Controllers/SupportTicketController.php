<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupportTicketMessageRequest;
use App\Http\Requests\StoreSupportTicketRequest;
use App\Http\Requests\UpdateSupportTicketStatusRequest;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\SupportTicketNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupportTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isTeacher(), 403);

        $query = SupportTicket::query()
            ->with(['teacher:id,name,email'])
            ->withCount('messages')
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderByDesc('updated_at');

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        return Inertia::render('Support/Index', [
            'tickets' => $query->get(),
            'canCreate' => $user->isTeacher(),
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    public function show(Request $request, SupportTicket $ticket): Response
    {
        abort_unless($ticket->canView($request->user()), 403);

        if ($request->user()->isAdmin() && $ticket->status === 'open') {
            $ticket->update([
                'status' => 'in_progress',
                'assigned_admin_id' => $request->user()->id,
            ]);
        }

        $ticket->load(['teacher:id,name,email', 'assignedAdmin:id,name']);

        $messages = $ticket->messages()
            ->with('user:id,name,role')
            ->orderBy('created_at')
            ->get()
            ->filter(function (SupportTicketMessage $message) use ($request) {
                if ($this->isAutomatedStatusMessage($message)) {
                    return false;
                }

                return ! $message->is_internal || $request->user()->isAdmin();
            })
            ->values()
            ->map(fn (SupportTicketMessage $message) => [
                'id' => $message->id,
                'body' => $message->body,
                'is_internal' => $message->is_internal,
                'created_at' => $message->created_at?->toIso8601String(),
                'user' => [
                    'id' => $message->user?->id,
                    'name' => $message->user?->name,
                    'role' => $message->user?->role?->value,
                ],
            ]);

        return Inertia::render('Support/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'status' => $ticket->status,
                'created_at' => $ticket->created_at?->toIso8601String(),
                'updated_at' => $ticket->updated_at?->toIso8601String(),
                'resolved_at' => $ticket->resolved_at?->toIso8601String(),
                'teacher' => $ticket->teacher,
                'assigned_admin' => $ticket->assignedAdmin,
            ],
            'messages' => $messages,
            'isAdmin' => $request->user()->isAdmin(),
            'canReply' => $ticket->canReply($request->user()),
        ]);
    }

    public function store(StoreSupportTicketRequest $request): RedirectResponse
    {
        $ticket = SupportTicket::query()->create([
            'teacher_id' => $request->user()->id,
            'subject' => $request->string('subject')->toString(),
            'description' => $request->string('description')->toString(),
            'status' => 'open',
        ]);

        SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => $request->string('description')->toString(),
            'is_internal' => false,
        ]);

        app(SupportTicketNotifier::class)->notifyOpened($ticket);

        return redirect()
            ->route('support.show', $ticket)
            ->with('success', 'Support ticket created.');
    }

    public function storeMessage(StoreSupportTicketMessageRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $isInternal = $request->user()->isAdmin() && $request->boolean('is_internal');

        $message = SupportTicketMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => $request->string('body')->toString(),
            'is_internal' => $isInternal,
        ]);

        if ($request->user()->isAdmin() && $ticket->status === 'open') {
            $ticket->update([
                'status' => 'in_progress',
                'assigned_admin_id' => $request->user()->id,
            ]);
        } else {
            $ticket->touch();
        }

        if (! $isInternal) {
            app(SupportTicketNotifier::class)->notifyReply(
                $request->user(),
                $ticket->fresh(['teacher', 'assignedAdmin']),
                $message,
            );
        }

        return back()->with('success', 'Reply added.');
    }

    public function updateStatus(UpdateSupportTicketStatusRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $status = $request->string('status')->toString();

        $ticket->update([
            'status' => $status,
            'assigned_admin_id' => $ticket->assigned_admin_id ?? $request->user()->id,
            'resolved_at' => $status === 'resolved' ? now() : null,
        ]);

        // Status lives on the ticket badge/details — do not spam the conversation thread.

        return back()->with('success', 'Ticket status updated.');
    }

    protected function isAutomatedStatusMessage(SupportTicketMessage $message): bool
    {
        return $message->is_internal
            && preg_match('/^Status changed to (open|in progress|resolved)\.$/i', trim($message->body)) === 1;
    }
}
