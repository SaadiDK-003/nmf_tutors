<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class StoreOptimizedImage
{
    /**
     * Store a raster upload as WebP when possible. SVG/ICO and failed conversions
     * fall back to the original file so admin uploads never brick.
     */
    public function store(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        ?string $basename = null,
    ): string {
        $mime = strtolower((string) $file->getMimeType());
        $originalExtension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');

        if (in_array($mime, ['image/svg+xml'], true) || $originalExtension === 'svg') {
            throw new \InvalidArgumentException('SVG uploads are not allowed.');
        }

        if (in_array($mime, ['image/x-icon', 'image/vnd.microsoft.icon'], true)
            || $originalExtension === 'ico') {
            return $this->storeOriginal($file, $directory, $disk, $basename, $originalExtension);
        }

        $webpPath = $this->storeAsWebpWithGd($file, $directory, $disk, $basename)
            ?? $this->storeAsWebpWithCwebp($file, $directory, $disk, $basename);

        if ($webpPath !== null) {
            return $webpPath;
        }

        Log::warning('StoreOptimizedImage: WebP conversion unavailable; storing original upload.');

        return $this->storeOriginal($file, $directory, $disk, $basename, $originalExtension ?: 'jpg');
    }

    protected function storeAsWebpWithGd(
        UploadedFile $file,
        string $directory,
        string $disk,
        ?string $basename,
    ): ?string {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $binary = file_get_contents($file->getRealPath());
            if ($binary === false) {
                return null;
            }

            $image = @imagecreatefromstring($binary);
            if ($image === false) {
                return null;
            }

            if (function_exists('imagepalettetotruecolor')) {
                @imagepalettetotruecolor($image);
            }
            if (function_exists('imagealphablending')) {
                imagealphablending($image, true);
            }
            if (function_exists('imagesavealpha')) {
                imagesavealpha($image, true);
            }

            ob_start();
            $encoded = imagewebp($image, null, 82);
            $webp = ob_get_clean();
            imagedestroy($image);

            if ($encoded === false || ! is_string($webp) || $webp === '') {
                return null;
            }

            return $this->putWebp($file, $directory, $disk, $basename, $webp);
        } catch (Throwable $e) {
            Log::warning('StoreOptimizedImage: GD conversion failed.', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function storeAsWebpWithCwebp(
        UploadedFile $file,
        string $directory,
        string $disk,
        ?string $basename,
    ): ?string {
        $cwebp = $this->cwebpBinary();
        if ($cwebp === null) {
            return null;
        }

        $source = $file->getRealPath();
        if (! is_string($source) || $source === '' || ! is_file($source)) {
            return null;
        }

        $temp = tempnam(sys_get_temp_dir(), 'nmf-webp-');
        if ($temp === false) {
            return null;
        }

        $output = $temp.'.webp';
        @unlink($temp);

        try {
            $process = new Process([$cwebp, '-q', '82', $source, '-o', $output]);
            $process->setTimeout(60);
            $process->run();

            if (! $process->isSuccessful() || ! is_file($output)) {
                Log::warning('StoreOptimizedImage: cwebp conversion failed.', [
                    'error' => $process->getErrorOutput() ?: $process->getOutput(),
                ]);

                return null;
            }

            $webp = file_get_contents($output);
            if ($webp === false || $webp === '') {
                return null;
            }

            return $this->putWebp($file, $directory, $disk, $basename, $webp);
        } catch (Throwable $e) {
            Log::warning('StoreOptimizedImage: cwebp conversion failed.', [
                'message' => $e->getMessage(),
            ]);

            return null;
        } finally {
            if (is_file($output)) {
                @unlink($output);
            }
        }
    }

    protected function putWebp(
        UploadedFile $file,
        string $directory,
        string $disk,
        ?string $basename,
        string $webp,
    ): string {
        $name = $this->buildFilename($file, $basename, 'webp');
        $path = trim($directory, '/').'/'.$name;
        Storage::disk($disk)->put($path, $webp);

        return $path;
    }

    protected function cwebpBinary(): ?string
    {
        foreach (['/usr/bin/cwebp', '/usr/local/bin/cwebp'] as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function storeOriginal(
        UploadedFile $file,
        string $directory,
        string $disk,
        ?string $basename,
        string $extension,
    ): string {
        $name = $this->buildFilename($file, $basename, $extension ?: 'bin');

        return $file->storeAs(trim($directory, '/'), $name, $disk);
    }

    protected function buildFilename(UploadedFile $file, ?string $basename, string $extension): string
    {
        $base = $basename
            ?? Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            ?: 'image';

        return $base.'-'.Str::lower(Str::random(6)).'.'.$extension;
    }
}
