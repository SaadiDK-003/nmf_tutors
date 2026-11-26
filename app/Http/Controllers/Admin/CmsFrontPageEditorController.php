<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCmsFrontPageRequest;
use App\Http\Requests\Admin\UploadCmsFrontImageRequest;
use App\Models\CmsPage;
use App\Services\StoreOptimizedImage;
use App\Support\CmsFrontPageDefaults;
use App\Support\PublicMediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class CmsFrontPageEditorController extends Controller
{
    public function update(UpdateCmsFrontPageRequest $request, string $slug): RedirectResponse
    {
        abort_unless(CmsFrontPageDefaults::supports($slug), 404);

        $page = CmsPage::query()->where('slug', $slug)->firstOrFail();
        $blocks = PublicMediaUrl::localizeTree(
            CmsFrontPageDefaults::merge($slug, $request->validated('content_blocks')),
        );

        $page->update([
            'content_blocks' => $blocks,
            'title' => $blocks['heroTitle']['text'] ?? $page->title,
            'excerpt' => $blocks['heroLead']['text'] ?? $page->excerpt,
            'meta_title' => $blocks['heroTitle']['text'] ?? $page->meta_title,
            'meta_description' => $blocks['heroLead']['text'] ?? $page->meta_description,
        ]);

        $redirect = $slug === 'home'
            ? redirect()->route('home')
            : redirect()->route('public.page', $slug);

        return $redirect->with('success', 'Page saved.');
    }

    public function uploadImage(UploadCmsFrontImageRequest $request, string $slug): JsonResponse
    {
        abort_unless(CmsFrontPageDefaults::supports($slug), 404);

        $path = app(StoreOptimizedImage::class)->store(
            $request->file('image'),
            'cms/'.$slug,
            'public',
        );

        return response()->json([
            'url' => PublicMediaUrl::storage($path),
            'path' => $path,
            'slot' => $request->validated('slot'),
        ]);
    }
}
