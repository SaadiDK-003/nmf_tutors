<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreTeacherRegistrationRequest;
use App\Models\User;
use App\Notifications\TeacherApplicationReceivedNotification;
use App\Services\AdminAlertNotifier;
use App\Services\AuditLogger;
use App\Services\CustomFieldService;
use App\Services\RegistrationCatalogService;
use App\Services\RegistrationFormService;
use App\Services\StoreOptimizedImage;
use App\Support\AvailabilityFormatter;
use App\Support\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TeacherRegistrationController extends Controller
{
    public function create(RegistrationFormService $forms, RegistrationCatalogService $catalogs): Response
    {
        return Inertia::render('Auth/RegisterTeacher', [
            'fields' => $forms->publicFields(Role::Teacher->value),
            'catalogs' => $catalogs->publicPayload(),
            'teacherAgreementPageUrl' => route('public.teacher-agreement'),
            'teacherAgreementPdfUrl' => asset('docs/nmf-tutors-teacher-agreement.pdf'),
        ]);
    }

    public function store(
        StoreTeacherRegistrationRequest $request,
        CustomFieldService $customFields,
        StoreOptimizedImage $images,
        AuditLogger $audit,
        RegistrationCatalogService $catalogs,
    ): RedirectResponse {
        $availability = AvailabilityFormatter::normalize($request->input('availability', []));
        $qualification = $request->string('qualifications')->toString();

        $cvPath = $request->file('cv')
            ? PrivateFileStorage::store($request->file('cv'), 'teachers/cvs')
            : null;
        $photoPath = null;

        if ($request->file('profile_photo')) {
            try {
                $photoPath = $images->store(
                    $request->file('profile_photo'),
                    'teachers/photos',
                    PrivateFileStorage::DISK,
                );
            } catch (\Throwable) {
                $photoPath = PrivateFileStorage::store($request->file('profile_photo'), 'teachers/photos');
            }
        }

        $email = Str::lower(trim($request->string('email')->toString()));

        $user = User::query()->forceCreate([
            'name' => $request->input('name') ?: $email,
            'email' => $email,
            'phone' => $request->input('phone'),
            'city' => $request->input('city'),
            'country' => $request->input('country'),
            'degree_title' => $request->input('degree_title'),
            'cv_path' => $cvPath,
            'profile_photo_path' => $photoPath,
            'password' => Str::password(32),
            'must_change_password' => true,
            'role' => Role::Teacher,
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'subjects' => json_encode(array_values($request->input('subjects', []))),
            'subjects_other' => $request->input('subjects_other'),
            'qualifications' => json_encode($qualification !== '' ? [$qualification] : []),
            'experience' => $request->input('experience'),
            'availability' => json_encode($availability),
            'curriculum_expertise' => json_encode(array_values($request->input('curriculum_expertise', []))),
            'curriculum_other' => $request->input('curriculum_other'),
            'teaching_levels' => json_encode(array_values($request->input('teaching_levels', []))),
            'payment_arrangement' => null,
            'hourly_rate_pkr' => null,
            'monthly_rate_8h_pkr' => null,
            'monthly_rate_12h_pkr' => null,
            'agreed_teacher_agreement_at' => now(),
            'agreed_no_private_solicitation_at' => now(),
            'agreed_info_accurate_at' => now(),
        ]);

        $payload = $request->input('custom_fields', []);
        if (! is_array($payload)) {
            $payload = [];
        }

        foreach ($request->file('custom_fields', []) ?? [] as $name => $file) {
            $payload[$name] = $file;
        }

        try {
            $customFields->syncForUser($user, $payload, Role::Teacher);
        } catch (\Throwable $exception) {
            PrivateFileStorage::delete($cvPath);
            PrivateFileStorage::delete($photoPath);
            $user->delete();

            throw $exception;
        }

        $subjects = $catalogs->subjectsLabelForUser($user);

        $audit->log(null, 'teacher.applied', $user, [
            'email' => $user->email,
            'subjects' => $subjects,
            'city' => $user->city,
            'review_url' => '/admin/teacher-applications?applicant='.$user->id,
        ]);

        app(AdminAlertNotifier::class)->notify(
            new TeacherApplicationReceivedNotification($user),
            'admin.teacher_application_received',
            'teacher_application:'.$user->id,
        );

        return redirect()
            ->route('login')
            ->with('application_received', [
                'role' => 'teacher',
                'title' => 'Thank you — we received your teacher application',
                'steps' => [
                    'We are reviewing it.',
                    'You will hear from us when it is approved.',
                    'Please do not try to sign in until then.',
                ],
            ]);
    }
}
