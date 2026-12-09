<?php

namespace App\Http\Middleware;

use App\Models\CmsPage;
use App\Services\Assistant\AssistantAvailability;
use App\Services\ExpireStaleClassAlerts;
use App\Services\PlatformSettingsService;
use App\Support\FeaturePhase;
use App\Support\NavBadges;
use App\Support\PendingAttendanceSession;
use App\Support\UploadLimits;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // Auto-absent must not depend on the optional post-class prompt UI.
        app(PendingAttendanceSession::class)->syncAutoAbsentForRequest($request);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'admin_role' => $user->admin_role?->value,
                    'is_active' => $user->is_active,
                    'portal_tour_completed' => $user->portal_tour_completed_at !== null,
                    'capabilities' => [
                        'cms' => $user->canManageCms(),
                        'settings' => $user->canManageSettings(),
                        'fields' => $user->canManageCustomFields(),
                        'staff' => $user->canManageStaff(),
                        'audit' => $user->canViewAuditLogs(),
                        'exports' => $user->canExportData(),
                        'system' => $user->canViewSystemHealth(),
                    ],
                ] : null,
            ],
            'canAccessDeveloperPortal' => $user?->canAccessDeveloperPortal() ?? false,
            'brand' => fn () => app(PlatformSettingsService::class)->brandPayload(),
            'features' => fn () => FeaturePhase::payload(),
            'publicSiteEnabled' => fn () => FeaturePhase::publicSiteAvailable(),
            'publicNav' => fn () => FeaturePhase::publicSiteAvailable()
                ? CmsPage::query()
                    ->inNav()
                    ->get(['title', 'slug', 'nav_label'])
                    ->map(fn (CmsPage $page) => [
                        'label' => $page->nav_label ?: $page->title,
                        'href' => '/pages/'.$page->slug,
                    ])
                    ->values()
                    ->all()
                : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'temp_password' => fn () => $request->session()->get('temp_password'),
                'login_email' => fn () => $request->session()->get('login_email'),
                'application_received' => fn () => $request->session()->get('application_received'),
            ],
            'notifications' => [
                'unread_count' => function () use ($user) {
                    if (! $user) {
                        return 0;
                    }

                    app(ExpireStaleClassAlerts::class)->forUser($user);

                    return $user->unreadNotifications()->count();
                },
            ],
            'navBadges' => fn () => app(NavBadges::class)->forUser($user),
            'meetJoinEarlyMinutes' => fn () => app(PlatformSettingsService::class)->meetJoinEarlyMinutes(),
            'pendingAttendanceSession' => fn () => app(PendingAttendanceSession::class)->forRequest($request),
            'attendancePromptCheckAt' => fn () => app(PendingAttendanceSession::class)->checkAtForRequest($request),
            'assistant' => fn () => app(AssistantAvailability::class)->inertiaPayload($user),
            'uploadLimits' => fn () => UploadLimits::inertiaPayload(),
        ];
    }
}
