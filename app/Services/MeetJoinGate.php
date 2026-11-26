<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class MeetJoinGate
{
    public function earlyMinutes(): int
    {
        return app(PlatformSettingsService::class)->meetJoinEarlyMinutes();
    }

    public function opensAt(ClassSession $session): Carbon
    {
        return $session->starts_at->copy()->subMinutes($this->earlyMinutes());
    }

    public function endsAt(ClassSession $session): Carbon
    {
        return $session->ends_at
            ? $session->ends_at->copy()
            : $session->starts_at->copy()->addHour();
    }

    public function windowIsOpen(ClassSession $session, ?CarbonInterface $now = null): bool
    {
        if (blank($session->meet_link) || $session->status === 'cancelled') {
            return false;
        }

        $now ??= now();

        return $now->greaterThanOrEqualTo($this->opensAt($session))
            && $now->lessThanOrEqualTo($this->endsAt($session));
    }

    /**
     * @return array{can_join: bool, status: string, message: string, opens_at: ?string, ends_at: ?string}
     */
    public function stateFor(ClassSession $session, ?CarbonInterface $now = null): array
    {
        $now ??= now();

        if (blank($session->meet_link)) {
            return [
                'can_join' => false,
                'status' => 'missing',
                'message' => 'Meet link not ready yet',
                'opens_at' => null,
                'ends_at' => null,
            ];
        }

        if ($session->status === 'cancelled') {
            return [
                'can_join' => false,
                'status' => 'cancelled',
                'message' => 'This class was cancelled',
                'opens_at' => null,
                'ends_at' => null,
            ];
        }

        $opensAt = $this->opensAt($session);
        $endsAt = $this->endsAt($session);

        if ($now->lt($opensAt)) {
            return [
                'can_join' => false,
                'status' => 'too_early',
                'message' => 'Join opens '.$this->earlyMinutes().' minutes before class ('.$opensAt->timezone(config('app.timezone'))->format('g:i A').')',
                'opens_at' => $opensAt->toIso8601String(),
                'ends_at' => $endsAt->toIso8601String(),
            ];
        }

        if ($now->gt($endsAt)) {
            return [
                'can_join' => false,
                'status' => 'ended',
                'message' => 'This class has ended',
                'opens_at' => $opensAt->toIso8601String(),
                'ends_at' => $endsAt->toIso8601String(),
            ];
        }

        return [
            'can_join' => true,
            'status' => 'open',
            'message' => 'Class is open — you can join now',
            'opens_at' => $opensAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
        ];
    }

    public function userMayBypassWindow(User $user): bool
    {
        // Admins may open Meet for support. Teachers must use the same join window
        // as students so upcoming classes are not marked "joined" by accident.
        return $user->isAdmin();
    }

    public function userCanAccessMeet(User $user, ClassSession $session, ?CarbonInterface $now = null): bool
    {
        if (blank($session->meet_link) || $session->status === 'cancelled') {
            return false;
        }

        if ($this->userMayBypassWindow($user)) {
            return true;
        }

        return $this->windowIsOpen($session, $now);
    }

    /**
     * Student-safe payload: never includes the raw Meet URL.
     *
     * @return array<string, mixed>
     */
    public function studentSessionPayload(ClassSession $session): array
    {
        $state = $this->stateFor($session);

        return [
            'id' => $session->id,
            'course_id' => $session->course_id,
            'teacher_id' => $session->teacher_id,
            'title' => $session->title,
            'notes' => $session->notes,
            'starts_at' => $session->starts_at?->toIso8601String(),
            'ends_at' => $session->ends_at?->toIso8601String(),
            'status' => $session->status,
            'session_kind' => $session->session_kind?->value ?? $session->session_kind,
            'has_meet' => filled($session->meet_link),
            'join_url' => filled($session->meet_link) ? route('sessions.join', $session) : null,
            'join_status' => $state['status'],
            'join_message' => $state['message'],
            'join_opens_at' => $state['opens_at'],
            'join_ends_at' => $state['ends_at'],
            'can_join' => $state['can_join'],
            'course' => $session->relationLoaded('course') ? $session->course : null,
            'teacher' => $session->relationLoaded('teacher') ? $session->teacher : null,
        ];
    }
}
