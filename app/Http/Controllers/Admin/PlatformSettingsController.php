<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePlatformSettingsRequest;
use App\Services\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PlatformSettingsController extends Controller
{
    public function edit(PlatformSettingsService $settings): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => $settings->brandPayload(),
        ]);
    }

    public function update(
        UpdatePlatformSettingsRequest $request,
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
                'assistant_enabled',
                'remove_logo',
                'remove_favicon',
            ]),
            $request->file('logo'),
            $request->file('favicon'),
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Portal branding and settings saved.');
    }
}
