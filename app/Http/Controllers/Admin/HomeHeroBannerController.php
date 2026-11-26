<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHomeHeroBannerRequest;
use App\Models\CmsPage;
use App\Services\StoreOptimizedImage;
use App\Support\CmsFrontPageDefaults;
use App\Support\PublicMediaUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class HomeHeroBannerController extends Controller
{
    public function edit(): Response
    {
        $blocks = $this->homeBlocks();

        return Inertia::render('Admin/Cms/HeroBanners', [
            'desktop' => [
                'src' => $blocks['heroBackground']['src'] ?? '/images/home/live-online-tutoring-banner.webp',
                'alt' => $blocks['heroBackground']['alt'] ?? '',
            ],
            'mobile' => [
                'src' => $blocks['heroBackgroundMobile']['src'] ?? '/images/home/live-online-tutoring-banner-mobile.webp',
                'alt' => $blocks['heroBackgroundMobile']['alt']
                    ?? $blocks['heroBackground']['alt']
                    ?? '',
            ],
        ]);
    }

    public function update(
        UpdateHomeHeroBannerRequest $request,
        StoreOptimizedImage $images,
    ): RedirectResponse {
        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $blocks = $this->homeBlocks($page);
        $alt = (string) $request->validated('alt');

        $desktopSrc = $blocks['heroBackground']['src'] ?? '/images/home/live-online-tutoring-banner.webp';
        $mobileSrc = $blocks['heroBackgroundMobile']['src'] ?? '/images/home/live-online-tutoring-banner-mobile.webp';

        /** @var UploadedFile|null $desktopFile */
        $desktopFile = $request->file('desktop_image');
        if ($desktopFile !== null) {
            $desktopSrc = PublicMediaUrl::storage(
                $images->store($desktopFile, 'cms/home', 'public'),
            );
        }

        /** @var UploadedFile|null $mobileFile */
        $mobileFile = $request->file('mobile_image');
        if ($mobileFile !== null) {
            $mobileSrc = PublicMediaUrl::storage(
                $images->store($mobileFile, 'cms/home', 'public'),
            );
        }

        $blocks['heroBackground'] = CmsFrontPageDefaults::image($desktopSrc, $alt);
        $blocks['heroBackgroundMobile'] = CmsFrontPageDefaults::image($mobileSrc, $alt);

        $page->update([
            'content_blocks' => PublicMediaUrl::localizeTree($blocks),
        ]);

        return redirect()
            ->route('admin.cms.hero-banners.edit')
            ->with('success', 'Homepage hero banners saved.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function homeBlocks(?CmsPage $page = null): array
    {
        $page ??= CmsPage::query()->where('slug', 'home')->firstOrFail();

        return PublicMediaUrl::localizeTree(
            CmsFrontPageDefaults::merge('home', $page->content_blocks),
        );
    }
}
