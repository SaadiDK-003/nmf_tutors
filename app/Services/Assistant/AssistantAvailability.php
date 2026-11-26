<?php

namespace App\Services\Assistant;

use App\Models\User;
use App\Services\PlatformSettingsService;

class AssistantAvailability
{
    public function __construct(protected PlatformSettingsService $settings) {}

    public function globallyEnabled(): bool
    {
        if (! (bool) config('nmf.assistant_enabled')) {
            return false;
        }

        return (bool) ($this->settings->brandPayload()['assistant_enabled'] ?? false);
    }

    public function enabledFor(?User $user): bool
    {
        if (! $this->globallyEnabled() || $user === null) {
            return false;
        }

        return $user->isStudent() || $user->isTeacher();
    }

    /**
     * @return array{enabled: bool, role: string}
     */
    public function inertiaPayload(?User $user): array
    {
        $role = 'guest';

        if ($user?->isTeacher()) {
            $role = 'teacher';
        } elseif ($user?->isStudent()) {
            $role = 'student';
        } elseif ($user?->isAdmin()) {
            $role = 'admin';
        }

        return [
            'enabled' => $this->enabledFor($user),
            'role' => $role,
        ];
    }
}
