<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PortalAccountApprovedNotification;
use App\Notifications\TeacherApplicationRejectedNotification;
use App\Services\AuditLogger;
use App\Support\TemporaryPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->query('type', 'all');

        $pendingTeachers = User::query()
            ->where('role', Role::Teacher)
            ->where('registration_status', RegistrationStatus::Pending)
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'email', 'phone', 'created_at', 'role', 'registration_status'])
            ->map(fn (User $user) => $this->applicationPayload($user, 'teacher'));

        $pendingStudents = User::query()
            ->where('role', Role::Student)
            ->where('registration_status', RegistrationStatus::Pending)
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'email', 'phone', 'created_at', 'role', 'registration_status', 'notification_email'])
            ->map(fn (User $user) => $this->applicationPayload($user, 'student'));

        $applications = match ($type) {
            'teacher' => $pendingTeachers,
            'student' => $pendingStudents,
            default => $pendingTeachers->concat($pendingStudents)->sortByDesc('created_at')->values(),
        };

        return response()->json([
            'applications' => $applications,
            'counts' => [
                'teacher' => $pendingTeachers->count(),
                'student' => $pendingStudents->count(),
            ],
        ]);
    }

    public function approve(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($user->isPendingTeacher()) {
            return $this->approveTeacher($request, $user, $audit);
        }

        if ($user->isPendingStudent()) {
            return $this->approveStudent($request, $user, $audit);
        }

        abort(404);
    }

    public function reject(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($user->isPendingTeacher()) {
            $notes = $request->validate([
                'registration_notes' => ['required', 'string', 'min:10', 'max:2000'],
            ])['registration_notes'];

            $user->rejectRegistration($request->user(), $notes);

            try {
                $user->notify(new TeacherApplicationRejectedNotification($notes));
            } catch (\Throwable $exception) {
                Log::error('Failed to send teacher rejection email.', [
                    'user_id' => $user->id,
                    'exception' => $exception->getMessage(),
                ]);
                report($exception);
            }

            $audit->log($request->user(), 'teacher.rejected', $user, [
                'email' => $user->email,
                'notes' => $notes,
            ]);

            return response()->json(['message' => 'Teacher application rejected.']);
        }

        if ($user->isPendingStudent()) {
            $notes = $request->validate([
                'registration_notes' => ['nullable', 'string', 'max:2000'],
            ])['registration_notes'] ?? null;

            $user->rejectRegistration($request->user(), $notes);

            $audit->log($request->user(), 'student.rejected', $user, [
                'email' => $user->email,
                'notes' => $notes,
            ]);

            return response()->json(['message' => 'Student application rejected.']);
        }

        abort(404);
    }

    private function approveTeacher(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        $notes = $request->validate([
            'registration_notes' => ['nullable', 'string', 'max:2000'],
        ])['registration_notes'] ?? null;

        $temporaryPassword = TemporaryPassword::generate();

        $user->forceFill([
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->approveRegistration($request->user(), $notes);

        try {
            $user->notify(new PortalAccountApprovedNotification($temporaryPassword, 'teacher'));
        } catch (\Throwable $exception) {
            Log::error('Failed to send teacher approval welcome email.', [
                'user_id' => $user->id,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }

        $audit->log($request->user(), 'teacher.approved', $user, [
            'email' => $user->email,
            'notes' => $notes,
        ]);

        return response()->json([
            'message' => 'Teacher approved.',
            'login_email' => $user->email,
            'temp_password' => $temporaryPassword,
        ]);
    }

    private function approveStudent(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        $hasPersonalEmail = filled($user->email) && ! str_ends_with((string) $user->email, '@students.nmf.local');

        $validated = $request->validate([
            'login_email' => [
                $hasPersonalEmail ? 'nullable' : 'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'registration_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $temporaryPassword = TemporaryPassword::generate();
        $loginEmail = Str::lower(trim((string) ($validated['login_email'] ?? '')));
        if ($loginEmail === '') {
            $loginEmail = Str::lower(trim((string) $user->email));
        }

        $currentEmail = Str::lower(trim((string) $user->email));
        $notificationEmail = is_string($user->notification_email)
            ? Str::lower(trim($user->notification_email))
            : '';

        if (
            $notificationEmail === ''
            && $currentEmail !== ''
            && ! str_ends_with($currentEmail, '@students.nmf.local')
        ) {
            $notificationEmail = $currentEmail;
        }

        $user->forceFill([
            'email' => $loginEmail,
            'notification_email' => $notificationEmail !== '' ? $notificationEmail : null,
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'email_verified_at' => now(),
        ])->save();

        $user->approveRegistration($request->user(), $validated['registration_notes'] ?? null);

        try {
            $user->notify(new PortalAccountApprovedNotification($temporaryPassword, 'student'));
        } catch (\Throwable $exception) {
            Log::error('Failed to send student approval welcome email.', [
                'user_id' => $user->id,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);
        }

        $audit->log($request->user(), 'student.approved', $user, [
            'email' => $user->email,
            'notes' => $validated['registration_notes'] ?? null,
        ]);

        return response()->json([
            'message' => 'Student approved.',
            'login_email' => $loginEmail,
            'temp_password' => $temporaryPassword,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationPayload(User $user, string $type): array
    {
        return [
            'id' => $user->id,
            'type' => $type,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'notification_email' => $user->notification_email,
            'created_at' => $user->created_at?->toIso8601String(),
            'registration_status' => $user->registration_status?->value,
        ];
    }
}
