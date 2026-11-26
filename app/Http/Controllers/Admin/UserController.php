<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminRole;
use App\Enums\CustomFieldType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\CustomFieldValue;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CustomFieldService;
use App\Services\RegistrationCatalogService;
use App\Services\StoreOptimizedImage;
use App\Support\AvailabilityFormatter;
use App\Support\PrivateFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(CustomFieldService $customFields, RegistrationCatalogService $catalogs): Response
    {
        $actor = auth()->user();

        // Directory: teachers, students, and Support Staff only — never Super Admins.
        $users = User::query()
            ->where(function ($query): void {
                $query->whereIn('role', [Role::Teacher, Role::Student])
                    ->orWhere(function ($adminQuery): void {
                        $adminQuery->where('role', Role::Admin)
                            ->where('admin_role', AdminRole::Support);
                    });
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->toAdminUserArray($user, $actor));

        $customFieldValues = [];
        foreach (User::query()->whereIn('role', [Role::Teacher, Role::Student])->get() as $user) {
            $customFieldValues[$user->id] = $customFields->valuesForUser($user);
        }

        $roles = collect([Role::Teacher, Role::Student])->map(fn (Role $role) => [
            'value' => $role->value,
            'label' => $role->label(),
        ])->values();

        if ($actor?->canManageStaff()) {
            $roles->push([
                'value' => Role::Admin->value,
                'label' => 'Support Staff',
                'admin_role' => AdminRole::Support->value,
            ]);
        }

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'roles' => $roles,
            'canManageStaff' => $actor?->canManageStaff() ?? false,
            'customFields' => [
                'teacher' => $customFields->activeFieldsForRole(Role::Teacher->value),
                'student' => $customFields->activeFieldsForRole(Role::Student->value),
            ],
            'customFieldValues' => $customFieldValues,
            'catalogs' => $catalogs->publicPayload(),
        ]);
    }

    public function store(StoreUserRequest $request, CustomFieldService $customFields, AuditLogger $audit): RedirectResponse
    {
        $payload = $request->safe()->only(['name', 'email', 'password', 'role']);

        if ($request->input('role') === Role::Admin->value) {
            $payload['admin_role'] = AdminRole::Support;
        }

        $user = User::query()->forceCreate([
            ...$payload,
            'is_active' => true,
        ]);

        if (! $user->isAdmin()) {
            $customFields->syncForUser(
                $user,
                $this->customFieldPayload($request),
                $user->role,
            );
        }

        $audit->log($request->user(), 'user.created', $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
            'admin_role' => $user->admin_role?->value,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', $user->isSupportStaff()
                ? 'Support Staff account created.'
                : 'Account created successfully.');
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        CustomFieldService $customFields,
        AuditLogger $audit,
        StoreOptimizedImage $images,
    ): RedirectResponse {
        abort_unless($this->canEditTarget($request->user(), $user), 403);

        if ($user->isAdmin() && $user->is($request->user())) {
            if (! $request->boolean('is_active')) {
                throw ValidationException::withMessages([
                    'is_active' => 'You cannot deactivate your own admin account.',
                ]);
            }
        }

        if ($user->isAdmin() && $request->input('role') !== Role::Admin->value) {
            throw ValidationException::withMessages([
                'role' => 'Admin accounts cannot be converted to teacher or student here.',
            ]);
        }

        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
            'admin_role' => $user->admin_role?->value,
            'is_active' => $user->is_active,
        ];

        $data = $request->safe()->only(['name', 'email']);

        if ($user->isSupportStaff()) {
            $data['role'] = Role::Admin->value;
            $data['admin_role'] = AdminRole::Support;
        } elseif (! $user->isAdmin()) {
            $nextRole = (string) $request->input('role', $user->role->value);
            if (in_array($nextRole, [Role::Teacher->value, Role::Student->value], true)) {
                $data['role'] = $nextRole;
            }
        }

        if (filled($request->input('password'))) {
            $data['password'] = $request->input('password');
        }

        $user->forceFill($data);

        if ($request->boolean('is_active')) {
            $user->forceFill([
                'is_active' => true,
                'deactivated_at' => null,
            ]);
        } else {
            $user->forceFill([
                'is_active' => false,
                'deactivated_at' => $user->deactivated_at ?? now(),
            ]);
        }

        if ($user->isTeacher()) {
            $this->applyTeacherProfile($request, $user, $images);
        }

        $user->save();

        if (! $user->isAdmin()) {
            $customFields->syncForUser(
                $user,
                $this->customFieldPayload($request),
                $user->role,
            );
        }

        $audit->log($request->user(), 'user.updated', $user, [
            'before' => $before,
            'after' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value ?? $user->role,
                'admin_role' => $user->admin_role?->value,
                'is_active' => $user->is_active,
            ],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Account updated successfully.');
    }

    public function deactivate(User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->canToggleActive(auth()->user(), $user), 403);

        $user->deactivate();

        $audit->log(auth()->user(), 'user.deactivated', $user, [
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
            'admin_role' => $user->admin_role?->value,
        ]);

        return back()->with('success', 'Account deactivated.');
    }

    public function activate(User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->canToggleActive(auth()->user(), $user), 403);

        $user->activate();

        $audit->log(auth()->user(), 'user.activated', $user, [
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
            'admin_role' => $user->admin_role?->value,
        ]);

        return back()->with('success', 'Account activated.');
    }

    public function destroy(User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($this->canDeleteTarget(auth()->user(), $user), 403);

        $properties = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
        ];

        $audit->log(auth()->user(), 'user.deleted', $user, $properties);

        foreach (['cv_path', 'profile_photo_path'] as $pathAttribute) {
            PrivateFileStorage::delete($user->{$pathAttribute});
        }

        $customFieldValues = CustomFieldValue::query()
            ->where('model_type', User::class)
            ->where('model_id', $user->id)
            ->with('field')
            ->get();

        foreach ($customFieldValues as $value) {
            if ($value->field?->type === CustomFieldType::File && filled($value->value)) {
                PrivateFileStorage::delete($value->value);
            }
        }

        CustomFieldValue::query()
            ->where('model_type', User::class)
            ->where('model_id', $user->id)
            ->delete();

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', $properties['name'].' was permanently deleted. That email can be reused.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function toAdminUserArray(User $user, ?User $actor): array
    {
        $base = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'admin_role' => $user->admin_role?->value,
            'admin_role_label' => $user->adminRoleLabel(),
            'is_active' => $user->is_active,
            'deactivated_at' => $user->deactivated_at,
            'created_at' => $user->created_at,
            'availability_slots' => $user->isTeacher() ? $user->availabilitySlots() : [],
            'availability_label' => $user->isTeacher() ? $user->availabilityLabel() : '',
            'can_edit' => $this->canEditTarget($actor, $user),
            'can_toggle_active' => $this->canToggleActive($actor, $user),
            'can_delete' => $this->canDeleteTarget($actor, $user),
        ];

        if (! $user->isTeacher()) {
            return $base;
        }

        $qualification = $user->decodedListField($user->qualifications);

        return [
            ...$base,
            'phone' => $user->phone,
            'city' => $user->city,
            'country' => $user->country,
            'degree_title' => $user->degree_title,
            'subjects' => $user->decodedListField($user->subjects),
            'subjects_other' => $user->subjects_other,
            'qualifications' => $qualification[0] ?? '',
            'curriculum_expertise' => $user->decodedListField($user->curriculum_expertise),
            'curriculum_other' => $user->curriculum_other,
            'teaching_levels' => $user->decodedListField($user->teaching_levels),
            'experience' => $user->experience,
            'payment_arrangement' => $user->payment_arrangement,
            'hourly_rate_pkr' => $user->hourly_rate_pkr,
            'monthly_rate_8h_pkr' => $user->monthly_rate_8h_pkr,
            'monthly_rate_12h_pkr' => $user->monthly_rate_12h_pkr,
            'cv_url' => filled($user->cv_path) ? route('admin.users.cv', $user) : null,
            'profile_photo_url' => filled($user->profile_photo_path) ? route('admin.users.photo', $user) : null,
            'agreed_teacher_agreement_at' => $user->agreed_teacher_agreement_at?->toIso8601String(),
            'agreed_no_private_solicitation_at' => $user->agreed_no_private_solicitation_at?->toIso8601String(),
            'agreed_info_accurate_at' => $user->agreed_info_accurate_at?->toIso8601String(),
        ];
    }

    protected function applyTeacherProfile(UpdateUserRequest $request, User $user, StoreOptimizedImage $images): void
    {
        if ($request->has('availability')) {
            $slots = AvailabilityFormatter::normalize($request->input('availability', []));
            $user->availability = $slots === [] ? null : json_encode($slots);
        }

        foreach (['phone', 'city', 'country', 'degree_title', 'subjects_other', 'curriculum_other', 'experience'] as $field) {
            if ($request->exists($field)) {
                $user->{$field} = $request->input($field);
            }
        }

        if ($request->exists('subjects')) {
            $user->subjects = json_encode(array_values($request->input('subjects', [])));
        }

        if ($request->exists('qualifications')) {
            $qualification = (string) $request->input('qualifications', '');
            $user->qualifications = json_encode($qualification !== '' ? [$qualification] : []);
        }

        if ($request->exists('curriculum_expertise')) {
            $user->curriculum_expertise = json_encode(array_values($request->input('curriculum_expertise', [])));
        }

        if ($request->exists('teaching_levels')) {
            $user->teaching_levels = json_encode(array_values($request->input('teaching_levels', [])));
        }

        if ($request->exists('payment_arrangement')) {
            $paymentArrangement = $request->input('payment_arrangement');
            $user->payment_arrangement = $paymentArrangement !== '' ? $paymentArrangement : null;
            $user->hourly_rate_pkr = $paymentArrangement === 'per_hour' ? $request->integer('hourly_rate_pkr') : null;
            $user->monthly_rate_8h_pkr = $paymentArrangement === 'monthly' && $request->filled('monthly_rate_8h_pkr')
                ? $request->integer('monthly_rate_8h_pkr')
                : null;
            $user->monthly_rate_12h_pkr = $paymentArrangement === 'monthly' && $request->filled('monthly_rate_12h_pkr')
                ? $request->integer('monthly_rate_12h_pkr')
                : null;
        }

        if ($request->file('cv')) {
            PrivateFileStorage::delete($user->cv_path);
            $user->cv_path = PrivateFileStorage::store($request->file('cv'), 'teachers/cvs');
        }

        if ($request->file('profile_photo')) {
            PrivateFileStorage::delete($user->profile_photo_path);
            try {
                $user->profile_photo_path = $images->store(
                    $request->file('profile_photo'),
                    'teachers/photos',
                    PrivateFileStorage::DISK,
                );
            } catch (\Throwable) {
                $user->profile_photo_path = PrivateFileStorage::store($request->file('profile_photo'), 'teachers/photos');
            }
        }
    }

    public function downloadCv(Request $request, User $user): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless(PrivateFileStorage::exists($user->cv_path), 404);

        $filename = basename((string) $user->cv_path) ?: 'cv.pdf';

        return PrivateFileStorage::download((string) $user->cv_path, $filename);
    }

    public function downloadPhoto(Request $request, User $user): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless(PrivateFileStorage::exists($user->profile_photo_path), 404);

        $filename = basename((string) $user->profile_photo_path) ?: 'photo.jpg';

        return PrivateFileStorage::download((string) $user->profile_photo_path, $filename, inline: true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function customFieldPayload(StoreUserRequest|UpdateUserRequest $request): array
    {
        $payload = $request->input('custom_fields', []);
        if (! is_array($payload)) {
            $payload = [];
        }

        $files = $request->file('custom_fields', []);
        if (is_array($files)) {
            foreach ($files as $name => $file) {
                $payload[$name] = $file;
            }
        }

        return $payload;
    }

    protected function canEditTarget(?User $actor, User $target): bool
    {
        if (! $actor?->isAdmin()) {
            return false;
        }

        if (! $target->isAdmin()) {
            return true;
        }

        return $actor->canManageStaff() && $target->isSupportStaff();
    }

    protected function canToggleActive(?User $actor, User $target): bool
    {
        if (! $actor?->isAdmin() || $target->is($actor)) {
            return false;
        }

        if (! $target->isAdmin()) {
            return true;
        }

        return $actor->canManageStaff() && $target->isSupportStaff();
    }

    protected function canDeleteTarget(?User $actor, User $target): bool
    {
        if (! $actor?->isAdmin() || $target->is($actor)) {
            return false;
        }

        if ($target->isSuperAdmin()) {
            return false;
        }

        if ($target->isTeacher() || $target->isStudent()) {
            return $this->canEditTarget($actor, $target);
        }

        // Super Admins may permanently delete Support Staff accounts.
        return $actor->canManageStaff() && $target->isSupportStaff();
    }
}
