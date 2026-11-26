<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\User;
use App\Notifications\PortalAccountApprovedNotification;
use App\Services\AuditLogger;
use App\Services\CustomFieldService;
use App\Support\AvailabilityFormatter;
use App\Support\StudentApplicationDuplicate;
use App\Support\TemporaryPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentApplicationController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const DAY_LABELS = [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ];

    public function index(Request $request, CustomFieldService $customFields): Response
    {
        $applications = User::query()
            ->where('role', Role::Student)
            ->whereNotNull('registration_status')
            ->with([
                'registrationReviewer:id,name',
                'registrationPreference.programme:id,name',
                'registrationPreference.level:id,name',
            ])
            ->orderByRaw("CASE registration_status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get([
                'id',
                'name',
                'email',
                'notification_email',
                'age',
                'school_name',
                'country',
                'city',
                'parent_name',
                'parent_whatsapp',
                'student_whatsapp',
                'alternate_contact',
                'tuition_support_types',
                'preferred_days',
                'preferred_timing',
                'preferred_availability',
                'timezone',
                'additional_requirements',
                'subjects_other',
                'curriculum_other',
                'level_other',
                'registration_status',
                'registration_notes',
                'registration_reviewed_at',
                'registration_reviewed_by',
                'is_active',
                'created_at',
            ]);

        $subjectIds = $applications
            ->flatMap(fn (User $user) => $user->registrationPreference?->subject_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter()
            ->values()
            ->all();

        $subjectLabels = RegistrationOption::query()
            ->whereIn('id', $subjectIds)
            ->pluck('label', 'id');

        $optionLabels = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->whereIn('key', [
                RegistrationOptionGroup::KEY_TUITION_SUPPORT,
                RegistrationOptionGroup::KEY_TIMEZONES,
            ]))
            ->get(['value', 'label'])
            ->pluck('label', 'value');

        $payload = $applications->map(function (User $user) use ($applications, $subjectLabels, $optionLabels) {
            $preference = $user->registrationPreference;
            $subjects = collect($preference?->subject_ids ?? [])
                ->map(fn ($id) => $subjectLabels->get((int) $id))
                ->filter()
                ->values()
                ->all();

            $tuitionSupport = collect($user->tuition_support_types ?? [])
                ->map(fn ($value) => $optionLabels->get($value, $value))
                ->filter()
                ->values()
                ->all();

            $preferredAvailability = AvailabilityFormatter::display($user->preferred_availability);
            if ($preferredAvailability === '' && filled($user->preferred_timing)) {
                $days = collect($user->preferred_days ?? [])
                    ->map(fn ($value) => self::DAY_LABELS[$value] ?? Str::title((string) $value))
                    ->filter()
                    ->implode(', ');
                $preferredAvailability = trim($days.($days !== '' ? ' · ' : '').$user->preferred_timing);
            }

            $isProvisionalEmail = str_ends_with((string) $user->email, '@students.nmf.local');
            $classLevel = filled($user->level_other)
                ? 'Other: '.$user->level_other
                : $preference?->level?->name;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'notification_email' => $user->notification_email,
                'is_provisional_email' => $isProvisionalEmail,
                'age' => $user->age,
                'school_name' => $user->school_name,
                'country' => $user->country,
                'city' => $user->city,
                'parent_name' => $user->parent_name,
                'parent_whatsapp' => $user->parent_whatsapp,
                'student_whatsapp' => $user->student_whatsapp,
                'alternate_contact' => $user->alternate_contact,
                'tuition_support_types' => $tuitionSupport,
                'preferred_availability' => $preferredAvailability !== '' ? $preferredAvailability : null,
                'timezone' => $optionLabels->get((string) $user->timezone, $user->timezone),
                'additional_requirements' => $user->additional_requirements,
                'subjects_other' => $user->subjects_other,
                'curriculum_other' => $user->curriculum_other,
                'level_other' => $user->level_other,
                'programme' => $preference?->programme?->name,
                'class_level' => $classLevel,
                'subjects' => $subjects,
                'registration_status' => $user->registration_status,
                'registration_notes' => $user->registration_notes,
                'registration_reviewed_at' => $user->registration_reviewed_at,
                'registration_reviewed_by' => $user->registration_reviewed_by,
                'registration_reviewer' => $user->registrationReviewer,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
                'duplicate_hint' => StudentApplicationDuplicate::hintFor($user, $applications),
            ];
        });

        $customFieldValues = [];
        foreach ($applications as $user) {
            $customFieldValues[$user->id] = $customFields->valuesForUser($user);
        }

        $focusId = $request->integer('applicant') ?: null;
        if ($focusId && ! $payload->contains('id', $focusId)) {
            $focusId = null;
        }

        return Inertia::render('Admin/StudentApplications', [
            'applications' => $payload,
            'customFieldValues' => $customFieldValues,
            'customFields' => $customFields->activeFieldsForRole(Role::Student->value),
            'pendingCount' => $applications->where('registration_status', RegistrationStatus::Pending)->count(),
            'focusApplicantId' => $focusId,
        ]);
    }

    public function approve(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($user->isPendingStudent(), 404);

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

        return back()
            ->with(
                'success',
                $user->name.' has been approved. A welcome email with a temporary password was sent — credentials below are shown only once for WhatsApp backup.',
            )
            ->with('login_email', $loginEmail)
            ->with('temp_password', $temporaryPassword);
    }

    public function reject(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($user->isPendingStudent(), 404);

        $notes = $request->validate([
            'registration_notes' => ['nullable', 'string', 'max:2000'],
        ])['registration_notes'] ?? null;

        $user->rejectRegistration($request->user(), $notes);

        $audit->log($request->user(), 'student.rejected', $user, [
            'email' => $user->email,
            'notes' => $notes,
        ]);

        return back()->with('success', $user->name."'s application was rejected.");
    }

    public function updateNotificationEmail(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($user->role === Role::Student && $user->registration_status !== null, 404);

        $request->merge([
            'notification_email' => Str::lower(trim((string) $request->input('notification_email', ''))),
        ]);

        $validated = $request->validate([
            'notification_email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $previous = $user->notification_email;
        $loginEmail = $user->email;

        $user->forceFill([
            'notification_email' => $validated['notification_email'],
        ])->save();

        $audit->log($request->user(), 'student.notification_email_updated', $user, [
            'email' => $loginEmail,
            'previous_notification_email' => $previous,
            'notification_email' => $user->notification_email,
        ]);

        return back()->with(
            'success',
            'Personal / notification email updated for '.$user->name.'. Portal login email was not changed.',
        );
    }
}
