<?php

namespace App\Support;

use App\Services\PlatformSettingsService;

final class UploadLimits
{
    public static function documentMaxKb(): int
    {
        return app(PlatformSettingsService::class)->documentMaxKb();
    }

    public static function imageMaxKb(): int
    {
        return max(1, (int) config('nmf.uploads.image_max_kb', 5120));
    }

    public static function logoMaxKb(): int
    {
        return max(1, (int) config('nmf.uploads.logo_max_kb', 2048));
    }

    public static function faviconMaxKb(): int
    {
        return max(1, (int) config('nmf.uploads.favicon_max_kb', 512));
    }

    public static function cmsImageMaxKb(): int
    {
        return max(1, (int) config('nmf.uploads.cms_image_max_kb', 8192));
    }

    public static function formatKilobytes(int $kilobytes): string
    {
        if ($kilobytes <= 0) {
            return '0 KB';
        }

        if ($kilobytes < 1024) {
            return $kilobytes.' KB';
        }

        $megabytes = $kilobytes / 1024;
        $formatted = rtrim(rtrim(number_format($megabytes, 1, '.', ''), '0'), '.');

        return $formatted.' MB';
    }

    /**
     * @return array{document_max_kb: int, document_max_label: string, image_max_kb: int, image_max_label: string, logo_max_kb: int, logo_max_label: string, favicon_max_kb: int, favicon_max_label: string, cms_image_max_kb: int, cms_image_max_label: string}
     */
    public static function inertiaPayload(): array
    {
        return [
            'document_max_kb' => self::documentMaxKb(),
            'document_max_label' => self::formatKilobytes(self::documentMaxKb()),
            'image_max_kb' => self::imageMaxKb(),
            'image_max_label' => self::formatKilobytes(self::imageMaxKb()),
            'logo_max_kb' => self::logoMaxKb(),
            'logo_max_label' => self::formatKilobytes(self::logoMaxKb()),
            'favicon_max_kb' => self::faviconMaxKb(),
            'favicon_max_label' => self::formatKilobytes(self::faviconMaxKb()),
            'cms_image_max_kb' => self::cmsImageMaxKb(),
            'cms_image_max_label' => self::formatKilobytes(self::cmsImageMaxKb()),
        ];
    }
}
