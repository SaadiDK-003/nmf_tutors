<?php

namespace Tests\Unit;

use App\Services\StoreOptimizedImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreOptimizedImageTest extends TestCase
{
    public function test_jpeg_upload_is_stored_as_webp_when_converter_available(): void
    {
        $this->skipWithoutWebpConverter();

        Storage::fake('public');

        $file = $this->uploadedFixture('portrait.jpg', 'image/jpeg');
        $path = app(StoreOptimizedImage::class)->store($file, 'home-teachers', 'public', 'portrait');

        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_png_upload_is_stored_as_webp_when_converter_available(): void
    {
        $this->skipWithoutWebpConverter();

        Storage::fake('public');

        $file = $this->uploadedFixture('banner.png', 'image/png');
        $path = app(StoreOptimizedImage::class)->store($file, 'cms/home', 'public', 'banner');

        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_svg_upload_is_rejected(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('mark.svg', 20, 'image/svg+xml');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SVG uploads are not allowed.');

        app(StoreOptimizedImage::class)->store($file, 'branding', 'public', 'mark');
    }

    protected function skipWithoutWebpConverter(): void
    {
        $hasGd = function_exists('imagewebp') && function_exists('imagecreatetruecolor');
        $hasCwebp = is_executable('/usr/bin/cwebp') || is_executable('/usr/local/bin/cwebp');

        if (! $hasGd && ! $hasCwebp) {
            $this->markTestSkipped('GD WebP or cwebp is required for this assertion.');
        }
    }

    /**
     * Build a real raster upload without requiring PHP GD (fake()->image needs GD).
     */
    protected function uploadedFixture(string $filename, string $mime): UploadedFile
    {
        $source = base_path('tests/Fixtures/images/'.$filename);
        $this->assertFileExists($source);

        $path = tempnam(sys_get_temp_dir(), 'nmf-img-');
        $this->assertNotFalse($path);
        $this->assertNotFalse(copy($source, $path));

        return new UploadedFile($path, $filename, $mime, null, true);
    }
}
