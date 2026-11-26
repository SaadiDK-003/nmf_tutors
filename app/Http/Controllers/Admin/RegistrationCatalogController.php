<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegistrationLevel;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Services\RegistrationCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationCatalogController extends Controller
{
    public function edit(RegistrationCatalogService $catalogs): Response
    {
        return Inertia::render('Admin/RegistrationCatalogs', $catalogs->adminPayload());
    }

    public function storeOption(Request $request, RegistrationCatalogService $catalogs): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'group_key' => ['required', 'string', 'in:subjects,qualifications,experience'],
            'label' => ['required', 'string', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $group = RegistrationOptionGroup::query()->where('key', $data['group_key'])->firstOrFail();
        $value = $catalogs->makeOptionValue($data['label']);
        $max = (int) $group->options()->max('sort_order');

        RegistrationOption::query()->create([
            'group_id' => $group->id,
            'value' => $value.'-'.Str::lower(Str::random(4)),
            'label' => $data['label'],
            'sort_order' => $max + 1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Option added.');
    }

    public function updateOption(Request $request, RegistrationOption $option): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $option->update([
            'label' => $data['label'],
            'is_active' => $request->boolean('is_active', $option->is_active),
            'sort_order' => $data['sort_order'] ?? $option->sort_order,
        ]);

        return back()->with('success', 'Option updated.');
    }

    public function destroyOption(Request $request, RegistrationOption $option): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);
        $option->delete();

        return back()->with('success', 'Option removed.');
    }

    public function storeProgramme(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $max = (int) RegistrationProgramme::query()->max('sort_order');

        RegistrationProgramme::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'sort_order' => $max + 1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Programme added.');
    }

    public function updateProgramme(Request $request, RegistrationProgramme $programme): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $programme->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active', $programme->is_active),
            'sort_order' => $data['sort_order'] ?? $programme->sort_order,
        ]);

        return back()->with('success', 'Programme updated.');
    }

    public function destroyProgramme(Request $request, RegistrationProgramme $programme): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);
        $programme->delete();

        return back()->with('success', 'Programme removed.');
    }

    public function storeLevel(Request $request, RegistrationCatalogService $catalogs): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'programme_id' => ['required', 'integer', 'exists:registration_programmes,id'],
            'name' => ['required', 'string', 'max:120'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'exists:registration_options,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $max = (int) RegistrationLevel::query()->where('programme_id', $data['programme_id'])->max('sort_order');

        $level = RegistrationLevel::query()->create([
            'programme_id' => $data['programme_id'],
            'name' => $data['name'],
            'sort_order' => $max + 1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $catalogs->syncLevelSubjects($level, $data['subject_ids'] ?? []);

        return back()->with('success', 'Class / level added.');
    }

    public function updateLevel(Request $request, RegistrationLevel $level, RegistrationCatalogService $catalogs): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'exists:registration_options,id'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $level->update([
            'name' => $data['name'],
            'is_active' => $request->boolean('is_active', $level->is_active),
            'sort_order' => $data['sort_order'] ?? $level->sort_order,
        ]);

        if (array_key_exists('subject_ids', $data)) {
            $catalogs->syncLevelSubjects($level, $data['subject_ids'] ?? []);
        }

        return back()->with('success', 'Class / level updated.');
    }

    public function destroyLevel(Request $request, RegistrationLevel $level): RedirectResponse
    {
        abort_unless($request->user()?->canManageCustomFields(), 403);
        $level->delete();

        return back()->with('success', 'Class / level removed.');
    }
}
