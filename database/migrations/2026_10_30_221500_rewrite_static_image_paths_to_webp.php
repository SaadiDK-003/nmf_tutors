<?php

use App\Models\CmsPage;
use App\Models\HomeTeacher;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        HomeTeacher::query()
            ->where(function ($query): void {
                $query->where('photo_path', 'like', '%.jpg')
                    ->orWhere('photo_path', 'like', '%.jpeg')
                    ->orWhere('photo_path', 'like', '%.png');
            })
            ->each(function (HomeTeacher $teacher): void {
                $path = (string) $teacher->photo_path;
                $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
                if (is_string($webp) && $webp !== $path && is_file(public_path($webp))) {
                    $teacher->forceFill(['photo_path' => $webp])->save();
                }
            });

        $home = CmsPage::query()->where('slug', 'home')->first();
        if ($home === null || ! is_array($home->content_blocks)) {
            return;
        }

        $encoded = json_encode($home->content_blocks);
        if (! is_string($encoded)) {
            return;
        }

        $rewritten = preg_replace(
            '#(/images/home/[^"\\\\]+)\.(jpe?g|png)#i',
            '$1.webp',
            $encoded,
        );

        if (is_string($rewritten) && $rewritten !== $encoded) {
            $home->forceFill([
                'content_blocks' => json_decode($rewritten, true),
            ])->save();
        }
    }

    public function down(): void
    {
        // Irreversible path rewrite; originals may still exist on disk.
    }
};
