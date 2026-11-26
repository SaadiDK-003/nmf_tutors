<?php

namespace Tests\Unit;

use App\Support\PublicMediaUrl;
use PHPUnit\Framework\TestCase;

class PublicMediaUrlTest extends TestCase
{
    public function test_path_strips_absolute_hosts(): void
    {
        $this->assertSame(
            '/favicon.png',
            PublicMediaUrl::path('https://nmftutors.socionext.pk/favicon.png'),
        );
        $this->assertSame(
            '/storage/branding/logo.png',
            PublicMediaUrl::path('https://nmftutors.com/storage/branding/logo.png'),
        );
        $this->assertSame('/logo.png', PublicMediaUrl::path('/logo.png'));
        $this->assertSame('/favicon.png', PublicMediaUrl::path(null, '/favicon.png'));
    }

    public function test_storage_and_asset_helpers_are_root_relative(): void
    {
        $this->assertSame('/storage/cms/home/a.jpg', PublicMediaUrl::storage('cms/home/a.jpg'));
        $this->assertSame('/videos/testimonials/a.mp4', PublicMediaUrl::asset('videos/testimonials/a.mp4'));
    }

    public function test_localize_tree_rewrites_src_keys(): void
    {
        $tree = [
            'founders' => [
                [
                    'photo' => [
                        'src' => 'https://nmftutors.socionext.pk/storage/cms/home/mohsin.jpg',
                        'alt' => 'Mohsin',
                    ],
                ],
            ],
        ];

        $localized = PublicMediaUrl::localizeTree($tree);

        $this->assertSame(
            '/storage/cms/home/mohsin.jpg',
            $localized['founders'][0]['photo']['src'],
        );
        $this->assertSame('Mohsin', $localized['founders'][0]['photo']['alt']);
    }
}
