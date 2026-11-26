<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactSubmissionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Contacts', [
            'submissions' => ContactSubmission::query()
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function markRead(ContactSubmission $contactSubmission): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $contactSubmission->markRead();

        return back()->with('success', 'Marked as read.');
    }

    public function destroy(ContactSubmission $contactSubmission): RedirectResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $contactSubmission->delete();

        return redirect()
            ->route('admin.cms.contacts.index')
            ->with('success', 'Submission deleted.');
    }
}
