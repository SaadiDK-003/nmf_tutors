<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSessionRecordingRequest;
use App\Models\ClassSession;
use App\Models\SessionRecording;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SessionRecordingController extends Controller
{
    public function store(
        StoreSessionRecordingRequest $request,
        ClassSession $session,
        AuditLogger $audit,
    ): RedirectResponse {
        $recording = $session->recordings()->create([
            ...$request->validated(),
            'added_by' => $request->user()->id,
        ]);

        $audit->log($request->user(), 'session.recording_added', $recording, [
            'session_id' => $session->id,
            'title' => $recording->title,
            'url' => $recording->url,
        ]);

        return back()->with('success', 'Recording saved.');
    }

    public function destroy(Request $request, ClassSession $session, SessionRecording $recording, AuditLogger $audit): RedirectResponse
    {
        abort_unless($recording->class_session_id === $session->id, 404);

        $user = $request->user();
        abort_unless(
            $user && ($user->isAdmin() || ($user->isTeacher() && $session->teacher_id === $user->id)),
            403,
        );

        $audit->log($user, 'session.recording_removed', $recording, [
            'session_id' => $session->id,
            'title' => $recording->title,
            'url' => $recording->url,
        ]);

        $recording->delete();

        return back()->with('success', 'Recording removed.');
    }
}
