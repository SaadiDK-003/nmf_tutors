<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreStudentRegistrationRequest;
use App\Models\RegistrationLevel;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Models\StudentRegistrationPreference;
use App\Models\User;
use App\Notifications\StudentApplicationReceivedNotification;
use App\Services\AdminAlertNotifier;
use App\Services\AuditLogger;
use App\Services\CustomFieldService;
use App\Services\RegistrationCatalogService;
use App\Services\RegistrationFormService;
use App\Support\AvailabilityFormatter;
use App\Support\GeoDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StudentRegistrationController extends Controller
{
    public function create(RegistrationFormService $forms, RegistrationCatalogService $catalogs): Response
    {
        return Inertia::render('Auth/RegisterStudent', [
            'fields' => $forms->publicFields(Role::Student->value),
            'catalogs' => $catalogs->publicPayload(),
        ]);
    }

    public function store(
        StoreStudentRegistrationRequest $request,
        CustomFieldService $customFields,
        AuditLogger $audit,
        RegistrationCatalogService $catalogs,
    ): RedirectResponse {
        $email = Str::lower(trim($request->string('email')->toString()));
        $slots = AvailabilityFormatter::normalize($request->input('preferred_availability'));
        $timezone = GeoDirectory::resolveTimezone(
            (string) $request->input('country', ''),
            is_string($request->input('timezone')) ? $request->input('timezone') : null,
            (string) $request->input('city', ''),
        );
        $levelOther = trim((string) $request->input('level_other', ''));
        $levelId = $levelOther !== '' ? null : ($request->integer('level_id') ?: null);

        $user = User::query()->forceCreate([
            'name' => $request->string('name')->toString(),
            'email' => $email,
            'notification_email' => str_ends_with($email, '@students.nmf.local') ? null : $email,
            'password' => Str::password(32),
            'must_change_password' => true,
            'role' => Role::Student,
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Pending,
            'age' => $request->integer('age'),
            'school_name' => $request->input('school_name'),
            'country' => $request->input('country'),
            'city' => $request->input('city'),
            'parent_name' => $request->input('parent_name'),
            'parent_whatsapp' => $request->input('parent_whatsapp'),
            'student_whatsapp' => $request->input('student_whatsapp'),
            'alternate_contact' => $request->input('alternate_contact'),
            'tuition_support_types' => array_values($request->input('tuition_support_types', [])),
            'preferred_availability' => $slots,
            'preferred_days' => collect($slots)->pluck('day')->unique()->values()->all(),
            'preferred_timing' => null,
            'timezone' => $timezone,
            'additional_requirements' => $request->input('additional_requirements'),
            'subjects_other' => $request->input('subjects_other'),
            'curriculum_other' => $request->input('curriculum_other'),
            'level_other' => $levelOther !== '' ? $levelOther : null,
        ]);

        $subjectValues = array_values($request->input('subjects', []));
        $subjectIds = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->whereIn('value', $subjectValues)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        StudentRegistrationPreference::query()->create([
            'user_id' => $user->id,
            'programme_id' => $request->integer('programme_id') ?: null,
            'level_id' => $levelId,
            'subject_ids' => $subjectIds,
        ]);

        $payload = $request->input('custom_fields', []);
        if (! is_array($payload)) {
            $payload = [];
        }

        foreach ($request->file('custom_fields', []) ?? [] as $name => $file) {
            $payload[$name] = $file;
        }

        $customFields->syncForUser($user, $payload, Role::Student);

        $programmeId = $request->integer('programme_id');
        $programmeName = $programmeId > 0
            ? RegistrationProgramme::query()->whereKey($programmeId)->value('name')
            : null;
        $levelName = $levelOther !== ''
            ? 'Other: '.$levelOther
            : ($levelId
                ? RegistrationLevel::query()->whereKey($levelId)->value('name')
                : null);
        $subjects = $catalogs->joinedLabelsForValues(
            RegistrationOptionGroup::KEY_SUBJECTS,
            $subjectValues,
            function (string $value) use ($user): ?string {
                if ($value === 'other' && filled($user->subjects_other)) {
                    return 'Other: '.$user->subjects_other;
                }

                return null;
            },
        );

        $audit->log(null, 'student.applied', $user, [
            'email' => $user->email,
            'programme' => $programmeName,
            'class_level' => $levelName,
            'subjects' => $subjects,
            'parent_whatsapp' => $user->parent_whatsapp,
            'review_url' => '/admin/student-applications?applicant='.$user->id,
        ]);

        app(AdminAlertNotifier::class)->notify(
            new StudentApplicationReceivedNotification($user),
            'admin.student_application_received',
            'student_application:'.$user->id,
        );

        return redirect()
            ->route('login')
            ->with('application_received', [
                'role' => 'student',
                'title' => 'Thank you — we received your student registration',
                'steps' => [
                    'Our team is reviewing it.',
                    'We will contact you on WhatsApp about next steps.',
                    'Please do not try to sign in until then.',
                ],
            ]);
    }
}
