<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCmsPageRequest;
use App\Http\Requests\Admin\UpdateCmsPageRequest;
use App\Models\CmsPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CmsPageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Pages', [
            'pages' => CmsPage::query()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(),
        ]);
    }

    public function store(StoreCmsPageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['slug']);
        $data['is_published'] = $request->boolean('is_published', true);
        $data['show_in_nav'] = $request->boolean('show_in_nav', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        CmsPage::query()->create($data);

        return redirect()
            ->route('admin.cms.pages.index')
            ->with('success', 'Page created.');
    }

    public function update(UpdateCmsPageRequest $request, CmsPage $cmsPage): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['slug']);
        $data['is_published'] = $request->boolean('is_published');
        $data['show_in_nav'] = $request->boolean('show_in_nav');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $cmsPage->update($data);

        return redirect()
            ->route('admin.cms.pages.index')
            ->with('success', 'Page updated.');
    }

    public function destroy(CmsPage $cmsPage): RedirectResponse
    {
        abort_unless(auth()->user()?->canManageCms(), 403);

        $cmsPage->delete();

        return redirect()
            ->route('admin.cms.pages.index')
            ->with('success', 'Page deleted.');
    }
}
