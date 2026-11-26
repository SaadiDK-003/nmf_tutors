<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Models\EnrollmentRequest;
use App\Models\RegistrationOptionGroup;
use App\Models\User;
use App\Services\RegistrationCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicTutorController extends Controller
{
    public function index(Request $request, RegistrationCatalogService $catalogs): Response
    {
        $subject = trim((string) $request->query('subject', ''));
        $q = trim((string) $request->query('q', ''));

        $experienceLabels = $catalogs->labelMapForGroup(RegistrationOptionGroup::KEY_EXPERIENCE);

        $tutors = User::query()
            ->where('role', Role::Teacher)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('registration_status')
                    ->orWhere('registration_status', RegistrationStatus::Approved);
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', "%{$q}%")
                        ->orWhere('subjects', 'like', "%{$q}%")
                        ->orWhere('qualifications', 'like', "%{$q}%");
                });
            })
            ->when($subject !== '', function ($query) use ($subject) {
                $query->where(function ($inner) use ($subject) {
                    $inner->where('subjects', 'like', '%"'.$subject.'"%')
                        ->orWhere('subjects', 'like', "%{$subject}%");
                });
            })
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'subjects',
                'qualifications',
                'experience',
                'availability',
            ])
            ->map(fn (User $tutor) => [
                'id' => $tutor->id,
                'name' => $tutor->name,
                'subjects' => $this->joinLabels(
                    $catalogs->labelsForValues(
                        RegistrationOptionGroup::KEY_SUBJECTS,
                        $tutor->decodedListField($tutor->subjects),
                    ),
                ),
                'qualifications' => $this->joinLabels(
                    $catalogs->labelsForValues(
                        RegistrationOptionGroup::KEY_QUALIFICATIONS,
                        $tutor->decodedListField($tutor->qualifications),
                    ),
                ),
                'experience' => $experienceLabels[(string) $tutor->experience] ?? $tutor->experience,
                'availability' => $tutor->availability,
            ]);

        $subjects = collect($catalogs->optionsForGroup(RegistrationOptionGroup::KEY_SUBJECTS))
            ->map(fn (array $option) => [
                'value' => $option['value'],
                'label' => $option['label'],
            ])
            ->values()
            ->all();

        return Inertia::render('Public/Tutors/Index', [
            'tutors' => $tutors,
            'filters' => [
                'q' => $q,
                'subject' => $subject,
            ],
            'subjects' => $subjects,
        ]);
    }

    public function show(User $tutor, RegistrationCatalogService $catalogs): Response
    {
        abort_unless($tutor->isTeacher() && $tutor->isActive(), 404);
        abort_unless(
            $tutor->registration_status === null || $tutor->registration_status === RegistrationStatus::Approved,
            404,
        );

        $experienceLabels = $catalogs->labelMapForGroup(RegistrationOptionGroup::KEY_EXPERIENCE);

        return Inertia::render('Public/Tutors/Show', [
            'tutor' => [
                'id' => $tutor->id,
                'name' => $tutor->name,
                'subjects' => $this->joinLabels(
                    $catalogs->labelsForValues(
                        RegistrationOptionGroup::KEY_SUBJECTS,
                        $tutor->decodedListField($tutor->subjects),
                    ),
                ),
                'qualifications' => $this->joinLabels(
                    $catalogs->labelsForValues(
                        RegistrationOptionGroup::KEY_QUALIFICATIONS,
                        $tutor->decodedListField($tutor->qualifications),
                    ),
                ),
                'experience' => $experienceLabels[(string) $tutor->experience] ?? $tutor->experience,
                'availability' => $tutor->availabilityLabel(),
            ],
        ]);
    }

    public function storeRequest(StoreEnrollmentRequest $request): RedirectResponse
    {
        EnrollmentRequest::query()->create([
            ...$request->validated(),
            'status' => 'new',
        ]);

        $redirect = $request->integer('teacher_id')
            ? route('public.tutors.show', $request->integer('teacher_id'))
            : route('public.tutors.index');

        return redirect($redirect)->with('success', 'Enrollment request submitted. Our team will follow up shortly.');
    }

    /**
     * @param  list<string>  $labels
     */
    protected function joinLabels(array $labels): ?string
    {
        $joined = implode(', ', array_values(array_filter($labels, fn ($label) => filled($label))));

        return $joined !== '' ? $joined : null;
    }
}
