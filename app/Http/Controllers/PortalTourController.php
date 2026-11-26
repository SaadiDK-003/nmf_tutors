<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PortalTourController extends Controller
{
    public function complete(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->portal_tour_completed_at === null) {
            $user->forceFill([
                'portal_tour_completed_at' => now(),
            ])->save();
        }

        return back();
    }
}
