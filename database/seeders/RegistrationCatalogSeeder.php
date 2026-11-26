<?php

namespace Database\Seeders;

use App\Models\RegistrationLevel;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Services\RegistrationCatalogService;
use App\Services\RegistrationFormService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RegistrationCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = app(RegistrationCatalogService::class);
        $catalog->ensureDefaults();
        // Keep student/teacher form system fields in sync on deploy (vps-setup seeds this).
        app(RegistrationFormService::class)->ensureDefaults();

        $subjectModels = RegistrationOption::query()
            ->whereHas('group', fn ($q) => $q->where('key', RegistrationOptionGroup::KEY_SUBJECTS))
            ->where('is_active', true)
            ->get()
            ->keyBy('value');

        $programmes = [
            'Cambridge IGCSE' => ['Grade 9', 'Grade 10', 'Grade 11'],
            'Cambridge O Level' => ['Grade 9', 'Grade 10', 'Grade 11'],
            'Cambridge AS & A Level' => ['AS Level', 'A2 Level'],
            'International Baccalaureate (IB)' => ['Grade 11', 'Grade 12'],
            'Pearson Edexcel' => ['Grade 9', 'Grade 10', 'Grade 11', 'AS Level', 'A2 Level'],
            'Oxford AQA' => ['Grade 9', 'Grade 10', 'Grade 11', 'AS Level', 'A2 Level'],
            'Other' => ['Grade 9', 'Grade 10', 'Grade 11', 'Grade 12', 'AS Level', 'A2 Level'],
        ];

        $defaultSubjectValues = [
            'mathematics',
            'additional-mathematics',
            'english-language',
            'english-literature',
            'physics',
            'chemistry',
            'biology',
            'economics',
            'business-studies',
        ];

        $activeSlugs = [];
        $order = 0;
        foreach ($programmes as $programmeName => $levels) {
            $slug = Str::slug($programmeName);
            $activeSlugs[] = $slug;

            $programme = RegistrationProgramme::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $programmeName,
                    'sort_order' => $order++,
                    'is_active' => true,
                ],
            );

            foreach ($levels as $levelIndex => $levelName) {
                $level = RegistrationLevel::query()->updateOrCreate(
                    [
                        'programme_id' => $programme->id,
                        'name' => $levelName,
                    ],
                    [
                        'sort_order' => $levelIndex,
                        'is_active' => true,
                    ],
                );

                $subjectIds = [];
                foreach ($defaultSubjectValues as $value) {
                    if ($subjectModels->has($value)) {
                        $subjectIds[] = $subjectModels[$value]->id;
                    }
                }

                $catalog->syncLevelSubjects($level, $subjectIds);
            }
        }

        RegistrationProgramme::query()
            ->whereNotIn('slug', $activeSlugs)
            ->update(['is_active' => false]);
    }
}
