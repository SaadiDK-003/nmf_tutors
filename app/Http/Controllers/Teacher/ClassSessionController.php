<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\UpdateClassSessionRequest;
use App\Models\ClassSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClassSessionController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ClassSession::class);

        $user = $request->user();

        return Inertia::render('Teacher/Sessions', [
            'sessions' => $user->taughtSessions()
                ->with([
                    'course:id,title,default_meet_link,reuse_meet_link',
                    'course.students:id,name,email',
                ])
                ->where('status', '!=', 'cancelled')
                ->orderBy('starts_at')
                ->get(),
        ]);
    }

    public function update(
        UpdateClassSessionRequest $request,
        ClassSession $session,
    ): RedirectResponse {
        $this->authorize('update', $session);

        $session->update($request->validated());

        return back()->with('success', 'Lesson notes saved.');
    }
}
