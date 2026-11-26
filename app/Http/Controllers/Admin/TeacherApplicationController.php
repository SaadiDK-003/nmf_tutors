<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\RegistrationOptionGroup;
use App\Models\User;
use App\Notifications\PortalAccountApprovedNotification;
use App\Notifications\TeacherApplicationRejectedNotification;
use App\Services\AuditLogger;
use App\Services\CustomFieldService;
use App\Services\RegistrationCatalogService;
use App\Support\AvailabilityFormatter;
use App\Support\TemporaryPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class TeacherApplicationController extends Controller
{
    public function index(
        Request $request,
        CustomFieldService $customFields,
        RegistrationCatalogService $catalogs,
    ): Response {
        $applications = User::query()
            ->where('role', Role::Teacher)
            ->whereNotNull('registration_status')
            ->with('registrationReviewer:id,name')
            ->orderByRaw("CASE registration_status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->get([
                'id',
                'name',
                'email',
                'phone',
                'city',
                'country',
                'degree_title',
                'cv_path',
                'profile_photo_path',
                'subjects',
                'subjects_other',
                'qualifications',
                'experience',
                'availability',
                'curriculum_expertise',
                'curriculum_other',
                'teaching_levels',
                'payment_arrangement',
                'hourly_rate_pkr',
                'monthly_rate_8h_pkr',
                'monthly_rate_12h_pkr',
                'agreed_teacher_agreement_at',
                'agreed_no_private_solicitation_at',
                'agreed_info_accurate_at',
                'registration_status',
                'registration_notes',
                'registration_reviewed_at',
                'registration_reviewed_by',
                'is_active',
                'created_at',
            ]);

        $experienceLabels = $catalogs->labelMapForGroup(RegistrationOptionGroup::KEY_EXPERIENCE);

        $payload = $applications->map(function (User $user) use ($catalogs, $experienceLabels) {
            $subjects = $catalogs->labelsForValues(
                RegistrationOptionGroup::KEY_SUBJECTS,
                $user->decodedListField($user->subjects),
                function (string $value) use ($user): ?string {
                    if ($value === 'other' && filled($user->subjects_other)) {
                        return 'Other: '.$user->subjects_other;
                    }

                    return null;
                },
            );

            $qualifications = $catalogs->labelsForValues(
                RegistrationOptionGroup::KEY_QUALIFICATIONS,
                $user->decodedListField($user->qualifications),
            );

            $curriculum = $catalogs->labelsForValues(
                RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE,
                $user->decodedListField($user->curriculum_expertise),
                function (string $value) use ($user): ?string {
                    if ($value === 'other' && filled($user->curriculum_other)) {
                        return 'Other: '.$user->curriculum_other;
                    }

                    return null;
                },
            );

            $levels = $catalogs->labelsForValues(
                RegistrationOptionGroup::KEY_TEACHING_LEVELS,
                $user->decodedListField($user->teaching_levels),
            );

            $availabilityFormatted = AvailabilityFormatter::format($user->availability);
            if ($availabilityFormatted === '' && is_string($user->availability) && $user->availability !== '') {
                $availabilityFormatted = $user->availability;
            }

            $paymentLabel = match ($user->payment_arrangement) {
                'per_hour' => 'Per Hour — PKR '.number_format((int) $user->hourly_rate_pkr).'/hr',
                'monthly' => (static function () use ($user): string {
                    $parts = [];
                    if (filled($user->monthly_rate_8h_pkr)) {
                        $parts[] = '8h: PKR '.number_format((int) $user->monthly_rate_8h_pkr);
                    }
                    if (filled($user->monthly_rate_12h_pkr)) {
                        $parts[] = '12h: PKR '.number_format((int) $user->monthly_rate_12h_pkr);
                    }

                    return $parts === [] ? 'Monthly' : 'Monthly — '.implode('; ', $parts);
                })(),
                default => $user->payment_arrangement,
            };

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'city' => $user->city,
                'country' => $user->country,
                'degree_title' => $user->degree_title,
                'cv_url' => filled($user->cv_path) ? route('admin.users.cv', $user) : null,
                'profile_photo_url' => filled($user->profile_photo_path) ? route('admin.users.photo', $user) : null,
                'subjects' => $subjects,
                'qualifications' => $qualifications,
                'curriculum_expertise' => $curriculum,
                'teaching_levels' => $levels,
                'experience' => $experienceLabels[(string) $user->experience] ?? $user->experience,
                'availability' => $availabilityFormatted !== '' ? $availabilityFormatted.' (PKT)' : null,
                'payment' => $paymentLabel,
                'agreements_accepted' => filled($user->agreed_teacher_agreement_at)
                    && filled($user->agreed_no_private_solicitation_at)
                    && filled($user->agreed_info_accurate_at),
                'registration_status' => $user->registration_status,
                'registration_notes' => $user->registration_notes,
                'registration_reviewed_at' => $user->registration_reviewed_at,
                'registration_reviewed_by' => $user->registration_reviewed_by,
                'registration_reviewer' => $user->registrationReviewer,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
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

        return Inertia::render('Admin/TeacherApplications', [
            'applications' => $payload,
            'customFieldValues' => $customFieldValues,
            'customFields' => $customFields->activeFieldsForRole(Role::Teacher->value),
            'pendingCount' => $applications->where('registration_status', RegistrationStatus::Pending)->count(),
            'focusApplicantId' => $focusId,
        ]);
    }

    public function approve(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($user->isPendingTeacher(), 404);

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

        return back()
            ->with(
                'success',
                $user->name.' has been approved as a teacher. A welcome email with a temporary password was sent — credentials below are shown only once for WhatsApp backup.',
            )
            ->with('login_email', $user->email)
            ->with('temp_password', $temporaryPassword);
    }

    public function reject(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($user->isPendingTeacher(), 404);

        $request->merge([
            'registration_notes' => trim((string) $request->input('registration_notes', '')),
        ]);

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

        return back()->with('success', $user->name."'s application was rejected. A rejection email with your reason was sent.");
    }
}
