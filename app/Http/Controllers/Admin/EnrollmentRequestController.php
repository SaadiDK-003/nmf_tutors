<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EnrollmentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/EnrollmentRequests', [
            'requests' => EnrollmentRequest::query()
                ->with('teacher:id,name')
                ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function update(Request $request, EnrollmentRequest $enrollmentRequest): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'status' => ['required', 'in:new,in_progress,closed'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $enrollmentRequest->update($data);

        return back()->with('success', 'Enrollment request updated.');
    }
}
