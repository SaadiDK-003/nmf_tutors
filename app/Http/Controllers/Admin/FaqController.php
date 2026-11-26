<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFaqRequest;
use App\Http\Requests\Admin\UpdateFaqRequest;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FaqController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Faqs', [
            'faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(StoreFaqRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_published'] = $request->boolean('is_published', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        Faq::query()->create($data);

        return redirect()
            ->route('admin.cms.faqs.index')
            ->with('success', 'FAQ created.');
    }

    public function update(UpdateFaqRequest $request, Faq $faq): RedirectResponse
    {
        $data = $request->validated();
        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $faq->update($data);

        return redirect()
            ->route('admin.cms.faqs.index')
            ->with('success', 'FAQ updated.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        abort_unless(auth()->user()?->canManageCms(), 403);

        $faq->delete();

        return redirect()
            ->route('admin.cms.faqs.index')
            ->with('success', 'FAQ deleted.');
    }
}
