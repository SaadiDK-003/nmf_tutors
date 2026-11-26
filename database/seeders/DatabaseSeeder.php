<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DemoPlatformSeeder::class,
            CmsContentSeeder::class,
            TestimonialSeeder::class,
            HomeTeacherSeeder::class,
            RegistrationCatalogSeeder::class,
            AssistantArticleSeeder::class,
        ]);

    }
}
