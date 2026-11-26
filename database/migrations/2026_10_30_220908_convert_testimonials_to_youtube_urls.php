<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('testimonials')->delete();

        if (Schema::hasColumn('testimonials', 'video_path') || Schema::hasColumn('testimonials', 'video_disk')) {
            try {
                foreach (Storage::disk('public')->files('testimonials') as $file) {
                    Storage::disk('public')->delete($file);
                }
            } catch (Throwable) {
                // Disk may be unavailable in some test/bootstrap contexts.
            }
        }

        Schema::table('testimonials', function (Blueprint $table) {
            if (Schema::hasColumn('testimonials', 'video_path')) {
                $table->dropColumn('video_path');
            }
            if (Schema::hasColumn('testimonials', 'video_disk')) {
                $table->dropColumn('video_disk');
            }
        });

        Schema::table('testimonials', function (Blueprint $table) {
            if (! Schema::hasColumn('testimonials', 'youtube_url')) {
                $table->string('youtube_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            if (Schema::hasColumn('testimonials', 'youtube_url')) {
                $table->dropColumn('youtube_url');
            }
        });

        Schema::table('testimonials', function (Blueprint $table) {
            if (! Schema::hasColumn('testimonials', 'video_path')) {
                $table->string('video_path')->default('');
            }
            if (! Schema::hasColumn('testimonials', 'video_disk')) {
                $table->string('video_disk')->default('public');
            }
        });
    }
};
