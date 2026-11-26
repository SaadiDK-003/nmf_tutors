<?php

namespace Database\Seeders;

use App\Models\HomeTeacher;
use App\Support\CmsFrontPageDefaults;
use Illuminate\Database\Seeder;

class HomeTeacherSeeder extends Seeder
{
    /**
     * Insert default homepage teachers that are missing.
     *
     * Never overwrites existing rows — live CMS edits (bios, photos, order)
     * on production must survive deploy / re-seed.
     */
    public function run(): void
    {
        $defaults = CmsFrontPageDefaults::blocks('home')['teachers'] ?? [];

        foreach (array_values($defaults) as $index => $teacher) {
            $name = (string) ($teacher['name']['text'] ?? '');
            $photoSrc = (string) ($teacher['photo']['src'] ?? '');

            if ($name === '' || $photoSrc === '') {
                continue;
            }

            $path = ltrim($photoSrc, '/');

            HomeTeacher::query()->firstOrCreate(
                ['name' => $name],
                [
                    'subjects' => $teacher['subjects']['text'] ?? null,
                    'qualifications' => $teacher['qualifications']['text'] ?? null,
                    'experience' => $teacher['experience']['text'] ?? null,
                    'photo_path' => $path,
                    'photo_disk' => HomeTeacher::DISK_PUBLIC_ROOT,
                    'sort_order' => ($index + 1) * 10,
                    'is_published' => true,
                ],
            );
        }
    }
}
