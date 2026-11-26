<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemHealthReport;
use Inertia\Inertia;
use Inertia\Response;

class SystemHealthController extends Controller
{
    public function show(SystemHealthReport $report): Response
    {
        $payload = $report->toArray();

        // Platform stack readout (env, PHP, Laravel, deploy SHA) is developer-only.
        if (! request()->user()?->canAccessDeveloperPortal()) {
            unset($payload['environment']);
        }

        return Inertia::render('Admin/SystemHealth', [
            'report' => $payload,
        ]);
    }
}
