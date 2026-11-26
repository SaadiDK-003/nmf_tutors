<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmailNotificationSettingsRequest;
use App\Services\AdminAlertNotifier;
use App\Services\EmailNotificationSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EmailNotificationSettingsController extends Controller
{
    public function edit(EmailNotificationSettings $settings): Response
    {
        return Inertia::render('Admin/EmailNotifications', $settings->adminPayload());
    }

    public function update(
        UpdateEmailNotificationSettingsRequest $request,
        EmailNotificationSettings $settings,
        AdminAlertNotifier $adminAlerts,
    ): RedirectResponse {
        $settings->update($request->safe()->array('toggles'));
        $adminAlerts->updateAlertEmail($request->string('admin_alert_email')->toString());

        return redirect()
            ->route('admin.email-notifications.edit')
            ->with('success', 'Email notification settings saved.');
    }
}
