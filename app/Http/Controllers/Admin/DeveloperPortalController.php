<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClearEarlyTeacherJoinsRequest;
use App\Http\Requests\Admin\UpdateDeveloperEmailNotificationsRequest;
use App\Http\Requests\Admin\UpdateDeveloperPlatformSettingsRequest;
use App\Models\ClassSession;
use App\Services\AdminAlertNotifier;
use App\Services\EmailNotificationSettings;
use App\Services\MeetJoinGate;
use App\Services\PlatformSettingsService;
use App\Services\SystemHealthReport;
use App\Support\FeaturePhase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class DeveloperPortalController extends Controller
{
    public function show(
        AdminAlertNotifier $adminAlerts,
        MeetJoinGate $gate,
        PlatformSettingsService $platformSettings,
        EmailNotificationSettings $emailSettings,
        SystemHealthReport $health,
    ): Response {
        $emailPayload = $emailSettings->adminPayload();

        return Inertia::render('Admin/DeveloperPortal', [
            'settings' => $platformSettings->brandPayload(),
            'email' => $emailPayload,
            'admin_alert_email' => $adminAlerts->alertEmail() ?? AdminAlertNotifier::DEFAULT_ALERT_EMAIL,
            'early_teacher_joins' => $this->earlyTeacherJoinsPayload($gate),
            'ops' => [
                'app_env' => (string) config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'app_url' => (string) config('app.url'),
                'mail_mailer' => (string) config('mail.default'),
                'mail_host' => (string) config('mail.mailers.smtp.host'),
                'mail_from' => (string) config('mail.from.address'),
                'feature_phase' => FeaturePhase::payload(),
                'public_site_enabled' => FeaturePhase::publicSiteAvailable(),
                'test_mode' => (bool) config('nmf.test_mode'),
                'meet_join_early_minutes' => $platformSettings->meetJoinEarlyMinutes(),
                'health' => $health->toArray(),
            ],
        ]);
    }

    public function updateSettings(
        UpdateDeveloperPlatformSettingsRequest $request,
        PlatformSettingsService $settings,
    ): RedirectResponse {
        $settings->update(
            $request->safe()->only([
                'site_name',
                'tagline',
                'support_email',
                'login_heading',
                'login_subheading',
                'footer_text',
                'whatsapp_enabled',
                'whatsapp_phone',
                'whatsapp_position',
                'whatsapp_hover_text',
                'whatsapp_default_message',
                'meet_join_early_minutes',
                'document_max_kb',
                'assistant_enabled',
                'remove_logo',
                'remove_favicon',
            ]),
            $request->file('logo'),
            $request->file('favicon'),
        );

        return redirect()
            ->route('admin.developer.show')
            ->with('success', 'Portal branding and settings saved.');
    }

    public function updateEmailNotifications(
        UpdateDeveloperEmailNotificationsRequest $request,
        EmailNotificationSettings $settings,
        AdminAlertNotifier $adminAlerts,
    ): RedirectResponse {
        $settings->update($request->safe()->array('toggles'));
        $adminAlerts->updateAlertEmail($request->string('admin_alert_email')->toString());

        return redirect()
            ->route('admin.developer.show')
            ->with('success', 'Email notification settings saved.');
    }

    public function sendTestMail(AdminAlertNotifier $adminAlerts): RedirectResponse
    {
        $email = $adminAlerts->alertEmail();

        if ($email === null || $email === '') {
            return redirect()
                ->route('admin.developer.show')
                ->with('error', 'Set an admin alert inbox before sending a test mail.');
        }

        try {
            Mail::raw(
                'NMF Tutors developer portal test mail at '.now()->toDateTimeString(),
                function ($message) use ($email): void {
                    $message->to($email)->subject('NMF admin alert inbox test');
                },
            );
        } catch (\Throwable $exception) {
            Log::error('Developer portal test mail failed.', [
                'alert_email' => $email,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);

            return redirect()
                ->route('admin.developer.show')
                ->with('error', 'Test mail failed: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.developer.show')
            ->with('success', 'Test mail sent to '.$email.'.');
    }

    public function clearEarlyTeacherJoins(
        ClearEarlyTeacherJoinsRequest $request,
        MeetJoinGate $gate,
    ): RedirectResponse {
        $ids = $this->earlyTeacherJoins($gate)->pluck('id')->all();

        if ($ids === []) {
            return redirect()
                ->route('admin.developer.show')
                ->with('success', 'No early teacher joins to clear.');
        }

        $cleared = ClassSession::query()
            ->whereIn('id', $ids)
            ->update(['teacher_joined_at' => null]);

        return redirect()
            ->route('admin.developer.show')
            ->with('success', "Cleared {$cleared} early teacher join mark(s).");
    }

    /**
     * @return list<array{id: int, title: string, course: string|null, teacher: string|null, starts_at: string, teacher_joined_at: string, opens_at: string}>
     */
    protected function earlyTeacherJoinsPayload(MeetJoinGate $gate): array
    {
        return $this->earlyTeacherJoins($gate)
            ->map(function (ClassSession $session) use ($gate): array {
                // ISO timestamps so the UI can format them the same way as Class Attendance.
                return [
                    'id' => $session->id,
                    'title' => $session->title,
                    'course' => $session->course?->title,
                    'teacher' => $session->teacher?->name,
                    'starts_at' => $session->starts_at->toIso8601String(),
                    'teacher_joined_at' => $session->teacher_joined_at?->toIso8601String() ?? '',
                    'opens_at' => $gate->opensAt($session)->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * @return Collection<int, ClassSession>
     */
    protected function earlyTeacherJoins(MeetJoinGate $gate): Collection
    {
        // Only not-yet-ended classes: clearing past joins would flip "Teacher joined"
        // to "did not join" on Class Attendance for classes that already happened.
        return ClassSession::query()
            ->whereNotNull('teacher_joined_at')
            ->where('status', '!=', 'cancelled')
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->with(['course:id,title', 'teacher:id,name'])
            ->orderByDesc('starts_at')
            ->limit(200)
            ->get(['id', 'course_id', 'teacher_id', 'title', 'starts_at', 'ends_at', 'teacher_joined_at'])
            ->filter(function (ClassSession $session) use ($gate): bool {
                if ($session->starts_at === null || $session->teacher_joined_at === null) {
                    return false;
                }

                return $session->teacher_joined_at->lt($gate->opensAt($session));
            })
            ->values();
    }
}
