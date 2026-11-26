<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\UpdateAvailabilityRequest;
use App\Support\AvailabilityFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Teacher/Availability', [
            'availability_slots' => $user->availabilitySlots(),
            'availability_label' => $user->availabilityLabel(),
        ]);
    }

    public function update(UpdateAvailabilityRequest $request): RedirectResponse
    {
        $slots = AvailabilityFormatter::normalize($request->input('availability', []));

        $request->user()->forceFill([
            'availability' => json_encode($slots),
        ])->save();

        return redirect()
            ->route('teacher.availability.edit')
            ->with('success', 'Availability updated.');
    }
}
