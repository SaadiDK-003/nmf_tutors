<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminCapability
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $capability): Response
    {
        $user = $request->user();

        $allowed = match ($capability) {
            'cms' => $user?->canManageCms() ?? false,
            'settings' => $user?->canManageSettings() ?? false,
            'fields' => $user?->canManageCustomFields() ?? false,
            'staff' => $user?->canManageStaff() ?? false,
            'audit' => $user?->canViewAuditLogs() ?? false,
            'system' => $user?->canViewSystemHealth() ?? false,
            default => false,
        };

        if (! $allowed) {
            abort(403);
        }

        return $next($request);
    }
}
