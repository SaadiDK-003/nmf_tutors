<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class AdminAlertNotifier
{
    public const DEFAULT_ALERT_EMAIL = 'nmftutors@gmail.com';

    public function __construct(
        protected PlatformSettingsService $platformSettings,
        protected EmailNotificationSettings $emailSettings,
    ) {}

    /**
     * @return Collection<int, User>
     */
    public function activeAdmins(): Collection
    {
        return User::query()
            ->where('role', Role::Admin)
            ->where('is_active', true)
            ->get();
    }

    /**
     * In-app alerts for every active admin; one outbound email to the shared inbox.
     */
    public function notify(Notification $notification, string $mailKey, string $context): void
    {
        $this->notifyDatabase($notification, $context);
        $this->notifyMail($notification, $mailKey, $context);
    }

    public function notifyDatabase(Notification $notification, string $context = 'admin_alert'): void
    {
        $admins = $this->activeAdmins();

        if ($admins->isEmpty()) {
            return;
        }

        try {
            NotificationFacade::sendNow($admins, $notification, ['database']);
        } catch (\Throwable $exception) {
            Log::error('Failed to store admin database alerts.', [
                'context' => $context,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }
    }

    public function notifyMail(Notification $notification, string $mailKey, string $context = 'admin_alert'): void
    {
        if (! $this->emailSettings->mailAllowed($mailKey)) {
            return;
        }

        $email = $this->alertEmail();

        if ($email === null) {
            return;
        }

        try {
            $inbox = (new AnonymousNotifiable)->route('mail', [$email => 'Admin']);

            NotificationFacade::sendNow($inbox, $notification, ['mail']);
        } catch (\Throwable $exception) {
            Log::error('Failed to email admin alert inbox.', [
                'context' => $context,
                'mail_key' => $mailKey,
                'alert_email' => $email,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }
    }

    public function alertEmail(): ?string
    {
        $stored = $this->platformSettings->current()->admin_alert_email;
        $normalized = is_string($stored) ? strtolower(trim($stored)) : '';

        if ($normalized !== '') {
            return $normalized;
        }

        // Fresh installs / unset rows: use the shared ops inbox.
        return self::DEFAULT_ALERT_EMAIL;
    }

    public function updateAlertEmail(?string $email): void
    {
        $normalized = is_string($email) ? strtolower(trim($email)) : '';

        $settings = $this->platformSettings->current();
        $settings->forceFill([
            'admin_alert_email' => $normalized === '' ? null : $normalized,
        ])->save();

        $this->platformSettings->forgetCache();
    }
}
