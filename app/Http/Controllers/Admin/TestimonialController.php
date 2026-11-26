<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTestimonialRequest;
use App\Http\Requests\Admin\UpdateTestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/Testimonials', [
            'testimonials' => Testimonial::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Testimonial $row) => $row->toAdminArray())
                ->values()
                ->all(),
        ]);
    }

    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $sortOrder = array_key_exists('sort_order', $data) && $data['sort_order'] !== null
            ? (int) $data['sort_order']
            : ((int) Testimonial::query()->max('sort_order')) + 10;

        Testimonial::query()->create([
            'name' => $data['name'],
            'detail' => $data['detail'] ?? null,
            'quote' => $data['quote'] ?? null,
            'youtube_url' => $data['youtube_url'],
            'sort_order' => $sortOrder,
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect()
            ->route('admin.cms.testimonials.index')
            ->with('success', 'Testimonial created.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->canManageCms(), 403);

        $data = $request->validate([
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['integer', 'distinct', 'exists:testimonials,id'],
        ]);

        foreach ($data['ordered_ids'] as $index => $id) {
            Testimonial::query()->whereKey($id)->update([
                'sort_order' => ($index + 1) * 10,
            ]);
        }

        return redirect()
            ->route('admin.cms.testimonials.index')
            ->with('success', 'Testimonial order updated.');
    }

    public function update(UpdateTestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->validated();

        $testimonial->update([
            'name' => $data['name'],
            'detail' => $data['detail'] ?? null,
            'quote' => $data['quote'] ?? null,
            'youtube_url' => $data['youtube_url'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.cms.testimonials.index')
            ->with('success', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        abort_unless(auth()->user()?->canManageCms(), 403);

        $testimonial->delete();

        return redirect()
            ->route('admin.cms.testimonials.index')
            ->with('success', 'Testimonial deleted.');
    }
}
