<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileStorage
{
    public const DISK = 'local';

    public const FALLBACK_DISK = 'public';

    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::DISK);
    }

    public static function exists(?string $path): bool
    {
        if (! filled($path)) {
            return false;
        }

        return self::diskFor($path) !== null;
    }

    public static function diskFor(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        if (Storage::disk(self::DISK)->exists($path)) {
            return self::DISK;
        }

        if (Storage::disk(self::FALLBACK_DISK)->exists($path)) {
            return self::FALLBACK_DISK;
        }

        return null;
    }

    public static function delete(?string $path): void
    {
        if (! filled($path)) {
            return;
        }

        foreach ([self::DISK, self::FALLBACK_DISK] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    public static function mimeType(string $path): ?string
    {
        $disk = self::diskFor($path);

        if ($disk === null) {
            return null;
        }

        $mime = Storage::disk($disk)->mimeType($path);

        return is_string($mime) && $mime !== '' ? $mime : null;
    }

    public static function download(string $path, string $filename, bool $inline = false): StreamedResponse
    {
        $disk = self::diskFor($path);
        abort_unless($disk !== null, 404);

        $mime = self::safeMime($path, $filename);
        $disposition = $inline ? 'inline' : 'attachment';

        return response()->streamDownload(function () use ($disk, $path): void {
            echo Storage::disk($disk)->get($path);
        }, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.addslashes(basename($filename)).'"',
        ]);
    }

    public static function safeMime(string $path, string $filename): string
    {
        $mime = self::mimeType($path);

        if ($mime !== null && ! str_starts_with($mime, 'text/html')) {
            return $mime;
        }

        return match (strtolower((string) pathinfo($filename, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'txt' => 'text/plain; charset=UTF-8',
            default => 'application/octet-stream',
        };
    }

    /**
     * Copy a DB-referenced relative path from the public disk to private local,
     * then remove the public copy. Keeps the same relative path string.
     *
     * @return 'migrated'|'already_private'|'missing'|'skipped'
     */
    public static function migrateFromPublic(?string $path, bool $dryRun = false): string
    {
        if (! self::isMigratableRelativePath($path)) {
            return 'skipped';
        }

        /** @var string $path */
        $onLocal = Storage::disk(self::DISK)->exists($path);
        $onPublic = Storage::disk(self::FALLBACK_DISK)->exists($path);

        if ($onLocal) {
            if (! $dryRun) {
                self::ensurePathReadableByWebServer($path);
                if ($onPublic) {
                    Storage::disk(self::FALLBACK_DISK)->delete($path);
                }
            }

            return 'already_private';
        }

        if (! $onPublic) {
            return 'missing';
        }

        if ($dryRun) {
            return 'migrated';
        }

        Storage::disk(self::DISK)->put($path, Storage::disk(self::FALLBACK_DISK)->get($path));

        if (! Storage::disk(self::DISK)->exists($path)) {
            return 'missing';
        }

        self::ensurePathReadableByWebServer($path);
        Storage::disk(self::FALLBACK_DISK)->delete($path);

        return 'migrated';
    }

    /**
     * After root-run migrates, PHP-FPM (www-data) must be able to read private files.
     */
    public static function ensurePathReadableByWebServer(string $path): void
    {
        $absolute = Storage::disk(self::DISK)->path($path);

        if (! is_file($absolute)) {
            return;
        }

        @chmod($absolute, 0644);

        $cursor = dirname($absolute);
        $privateRoot = rtrim(Storage::disk(self::DISK)->path(''), DIRECTORY_SEPARATOR);
        $webUser = env('WEB_USER', 'www-data');

        while ($cursor !== '' && str_starts_with($cursor, $privateRoot)) {
            if (is_dir($cursor)) {
                @chmod($cursor, 0755);
                if (function_exists('posix_geteuid') && posix_geteuid() === 0 && function_exists('chown')) {
                    @chown($cursor, $webUser);
                    @chgrp($cursor, $webUser);
                }
            }

            if ($cursor === $privateRoot) {
                break;
            }

            $parent = dirname($cursor);
            if ($parent === $cursor) {
                break;
            }
            $cursor = $parent;
        }

        if (function_exists('posix_geteuid') && posix_geteuid() === 0 && function_exists('chown')) {
            @chown($absolute, $webUser);
            @chgrp($absolute, $webUser);
        }
    }

    public static function ensurePrivateRootReadableByWebServer(): void
    {
        $privateRoot = rtrim(Storage::disk(self::DISK)->path(''), DIRECTORY_SEPARATOR);
        $webUser = env('WEB_USER', 'www-data');

        if (! is_dir($privateRoot)) {
            return;
        }

        @chmod($privateRoot, 0755);

        if (function_exists('posix_geteuid') && posix_geteuid() === 0 && function_exists('chown')) {
            @chown($privateRoot, $webUser);
            @chgrp($privateRoot, $webUser);
        }
    }

    public static function isMigratableRelativePath(?string $path): bool
    {
        if (! filled($path)) {
            return false;
        }

        $path = trim($path);

        if ($path === '' || str_contains($path, '://') || str_starts_with($path, '/')) {
            return false;
        }

        if (str_contains($path, '..')) {
            return false;
        }

        return true;
    }
}
