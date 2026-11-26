<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'name' => 'Ayaan Bashir',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=aIASiLBh9oo',
                'sort_order' => 10,
            ],
            [
                'name' => 'Ayaan Rizwan',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=62JFrW3txHw',
                'sort_order' => 20,
            ],
            [
                'name' => 'Inaaya Kamran',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=FvI5gMdvZ-o',
                'sort_order' => 30,
            ],
            [
                'name' => 'Maeli',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=qoQMG-mcCv0',
                'sort_order' => 40,
            ],
            [
                'name' => 'Moaaz Shah',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=z74spa-DiZ8',
                'sort_order' => 50,
            ],
            [
                'name' => 'Sheza',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=w1u0pR360Dw',
                'sort_order' => 60,
            ],
            [
                'name' => 'Sarah',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=squj_F2aslk',
                'sort_order' => 70,
            ],
            [
                'name' => 'Rafay',
                'detail' => 'Student',
                'quote' => null,
                'youtube_url' => 'https://www.youtube.com/watch?v=-8JQyHlB-c0',
                'sort_order' => 80,
            ],
        ];

        Testimonial::query()->delete();

        foreach ($rows as $row) {
            Testimonial::query()->create([
                ...$row,
                'is_published' => true,
            ]);
        }
    }
}
