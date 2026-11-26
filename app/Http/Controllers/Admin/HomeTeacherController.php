<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHomeTeacherRequest;
use App\Http\Requests\Admin\UpdateHomeTeacherRequest;
use App\Models\HomeTeacher;
use App\Services\CreateHomeTeacherPortalAccount;
use App\Services\StoreOptimizedImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HomeTeacherController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Teachers', [
            'teachers' => HomeTeacher::query()
                ->with('user:id,email,is_active')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (HomeTeacher $row) => $row->toAdminArray())
                ->values()
                ->all(),
        ]);
    }

    public function store(
        StoreHomeTeacherRequest $request,
        CreateHomeTeacherPortalAccount $createPortalAccount,
    ): RedirectResponse {
        $data = $request->validated();
        /** @var UploadedFile $photo */
        $photo = $request->file('photo');

        $sortOrder = array_key_exists('sort_order', $data) && $data['sort_order'] !== null
            ? (int) $data['sort_order']
            : ((int) HomeTeacher::query()->max('sort_order')) + 10;

        $homeTeacher = HomeTeacher::query()->create([
            'name' => $data['name'],
            'subjects' => $data['subjects'] ?? null,
            'qualifications' => $data['qualifications'] ?? null,
            'experience' => $data['experience'] ?? null,
            'photo_path' => $this->storePhoto($photo),
            'photo_disk' => HomeTeacher::DISK_STORAGE,
            'sort_order' => $sortOrder,
            'is_published' => $request->boolean('is_published', true),
        ]);

        $redirect = redirect()->route('admin.cms.teachers.index');

        if ($request->boolean('create_account')) {
            $result = $createPortalAccount->handle($homeTeacher, (string) $data['email']);

            return $redirect
                ->with('success', 'Teacher profile and portal account created. Copy the temporary password now — it is shown only once.')
                ->with('temp_password', $result['temporary_password']);
        }

        return $redirect->with('success', 'Teacher profile created.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canManageCms(), 403);

        $data = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'distinct', 'exists:home_teachers,id'],
        ]);

        foreach ($data['ordered_ids'] as $index => $id) {
            HomeTeacher::query()->whereKey($id)->update([
                'sort_order' => ($index + 1) * 10,
            ]);
        }

        return redirect()
            ->route('admin.cms.teachers.index')
            ->with('success', 'Teacher order updated.');
    }

    public function update(
        UpdateHomeTeacherRequest $request,
        HomeTeacher $homeTeacher,
        CreateHomeTeacherPortalAccount $createPortalAccount,
    ): RedirectResponse {
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'subjects' => $data['subjects'] ?? null,
            'qualifications' => $data['qualifications'] ?? null,
            'experience' => $data['experience'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('photo')) {
            /** @var UploadedFile $photo */
            $photo = $request->file('photo');
            $homeTeacher->deleteStoredPhoto();
            $payload['photo_path'] = $this->storePhoto($photo);
            $payload['photo_disk'] = HomeTeacher::DISK_STORAGE;
        }

        $homeTeacher->update($payload);

        if ($homeTeacher->user_id !== null) {
            $homeTeacher->user?->forceFill([
                'name' => $homeTeacher->name,
                'subjects' => $homeTeacher->subjects,
                'qualifications' => $homeTeacher->qualifications,
                'experience' => $homeTeacher->experience,
            ])->save();
        }

        $redirect = redirect()->route('admin.cms.teachers.index');

        if ($request->boolean('create_account') && $homeTeacher->user_id === null) {
            $result = $createPortalAccount->handle($homeTeacher->fresh(), (string) $data['email']);

            return $redirect
                ->with('success', 'Portal account created. Copy the temporary password now — it is shown only once.')
                ->with('temp_password', $result['temporary_password']);
        }

        return $redirect->with('success', 'Teacher profile updated.');
    }

    public function createAccount(
        Request $request,
        HomeTeacher $homeTeacher,
        CreateHomeTeacherPortalAccount $createPortalAccount,
    ): RedirectResponse {
        abort_unless($request->user()?->canManageCms(), 403);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ], [
            'email.unique' => 'That email is already used by another account.',
        ]);

        $result = $createPortalAccount->handle($homeTeacher, $data['email']);

        return redirect()
            ->route('admin.cms.teachers.index')
            ->with('success', 'Portal account created. Copy the temporary password now — it is shown only once.')
            ->with('temp_password', $result['temporary_password']);
    }

    public function destroy(HomeTeacher $homeTeacher): RedirectResponse
    {
        abort_unless(auth()->user()?->canManageCms(), 403);

        $homeTeacher->deleteStoredPhoto();
        $homeTeacher->delete();

        return redirect()
            ->route('admin.cms.teachers.index')
            ->with('success', 'Teacher profile deleted.');
    }

    protected function storePhoto(UploadedFile $photo): string
    {
        $basename = Str::slug(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'teacher';

        return app(StoreOptimizedImage::class)->store(
            $photo,
            'home-teachers',
            HomeTeacher::DISK_STORAGE,
            $basename,
        );
    }
}
