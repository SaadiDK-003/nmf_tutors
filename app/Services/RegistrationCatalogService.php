<?php

namespace App\Services;

use App\Models\RegistrationLevel;
use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Models\User;
use Illuminate\Support\Str;

class RegistrationCatalogService
{
    /**
     * @var array<string, array<string, string>>
     */
    protected array $labelMaps = [];

    public function ensureDefaults(): void
    {
        foreach ([
            RegistrationOptionGroup::KEY_SUBJECTS => 'Teaching Subjects',
            RegistrationOptionGroup::KEY_QUALIFICATIONS => 'Highest Academic Qualification',
            RegistrationOptionGroup::KEY_EXPERIENCE => 'Teaching Experience',
            RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE => 'Curriculum Expertise',
            RegistrationOptionGroup::KEY_TEACHING_LEVELS => 'Grade / Teaching Level',
            RegistrationOptionGroup::KEY_TUITION_SUPPORT => 'Type of Academic Support',
            RegistrationOptionGroup::KEY_TIMEZONES => 'Time Zone',
        ] as $key => $label) {
            RegistrationOptionGroup::query()->updateOrCreate(
                ['key' => $key],
                ['label' => $label],
            );
        }

        $this->syncCanonicalOptions();
    }

    /**
     * Keep teacher catalog labels/values aligned with the final registration brief.
     */
    public function syncCanonicalOptions(): void
    {
        foreach ($this->canonicalOptions() as $groupKey => $labels) {
            $this->replaceGroupOptions($groupKey, $labels);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function canonicalOptions(): array
    {
        return [
            RegistrationOptionGroup::KEY_SUBJECTS => [
                'Mathematics',
                'Additional Mathematics',
                'Further Mathematics',
                'Physics',
                'Chemistry',
                'Biology',
                'English Language',
                'English Literature',
                'Computer Science',
                'Information Technology',
                'Accounting',
                'Business Studies',
                'Economics',
                'Statistics',
                'Urdu',
                'Islamiyat',
                'Pakistan Studies',
                'General Science',
                'Other',
            ],
            RegistrationOptionGroup::KEY_QUALIFICATIONS => [
                "Bachelor's Degree",
                "Master's Degree",
                'MPhil',
                'PhD',
            ],
            RegistrationOptionGroup::KEY_EXPERIENCE => [
                'Less than 1 year',
                '1–2 years',
                '3–5 years',
                '6–10 years',
                '11–15 years',
                'More than 15 years',
            ],
            RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE => [
                'Cambridge IGCSE',
                'Cambridge O Level',
                'Cambridge AS & A Level',
                'International Baccalaureate (IB)',
                'Pearson Edexcel',
                'Oxford AQA',
                'Other',
            ],
            RegistrationOptionGroup::KEY_TEACHING_LEVELS => [
                'Primary',
                'Middle School',
                'Secondary',
                'Higher Secondary',
                'College',
            ],
            RegistrationOptionGroup::KEY_TUITION_SUPPORT => [
                'Regular Tuition',
                'Exam Preparation',
                'Homework Assistance',
                'Concept Building',
                'Revision and Practice',
            ],
            RegistrationOptionGroup::KEY_TIMEZONES => [
                'Asia/Karachi (PKT, UTC+5)',
                'Asia/Dubai (GST, UTC+4)',
                'Asia/Riyadh (AST, UTC+3)',
                'Europe/London (GMT/BST)',
                'Europe/Berlin (CET/CEST)',
                'America/New_York (EST/EDT)',
                'America/Chicago (CST/CDT)',
                'America/Los_Angeles (PST/PDT)',
                'Asia/Singapore (SGT, UTC+8)',
                'Asia/Kolkata (IST, UTC+5:30)',
                'Australia/Sydney (AEST/AEDT)',
                'Other',
            ],
        ];
    }

    /**
     * Ensure canonical options exist. Existing rows keep admin-edited label, sort, and visibility.
     *
     * @param  list<string>  $labels
     */
    public function replaceGroupOptions(string $groupKey, array $labels): void
    {
        $group = RegistrationOptionGroup::query()->where('key', $groupKey)->first();

        if (! $group) {
            return;
        }

        foreach ($labels as $index => $label) {
            $value = $this->makeOptionValue($label);

            RegistrationOption::query()->firstOrCreate(
                [
                    'group_id' => $group->id,
                    'value' => $value,
                ],
                [
                    'label' => $label,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return list<array{id: int, value: string, label: string}>
     */
    public function optionsForGroup(string $groupKey): array
    {
        $group = RegistrationOptionGroup::query()->where('key', $groupKey)->first();

        // Bootstrap catalogs only when missing — not on every public registration page view.
        if (! $group) {
            $this->ensureDefaults();
            $group = RegistrationOptionGroup::query()->where('key', $groupKey)->first();
        }

        if (! $group) {
            return [];
        }

        return $group->activeOptions()
            ->get()
            ->map(fn (RegistrationOption $option) => [
                'id' => $option->id,
                'value' => $option->value,
                'label' => $option->label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function optionValues(string $groupKey): array
    {
        return collect($this->optionsForGroup($groupKey))->pluck('value')->all();
    }

    /**
     * Value → label map including inactive options (for historical rows).
     *
     * @return array<string, string>
     */
    public function labelMapForGroup(string $groupKey): array
    {
        if (isset($this->labelMaps[$groupKey])) {
            return $this->labelMaps[$groupKey];
        }

        $group = RegistrationOptionGroup::query()->where('key', $groupKey)->first();

        if (! $group) {
            $this->ensureDefaults();
            $group = RegistrationOptionGroup::query()->where('key', $groupKey)->first();
        }

        if (! $group) {
            return $this->labelMaps[$groupKey] = [];
        }

        return $this->labelMaps[$groupKey] = $group->options()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['value', 'label'])
            ->mapWithKeys(fn (RegistrationOption $option) => [(string) $option->value => (string) $option->label])
            ->all();
    }

    /**
     * @param  list<string>|list<mixed>  $values
     * @param  (callable(string): (?string))|null  $other
     * @return list<string>
     */
    public function labelsForValues(string $groupKey, array $values, ?callable $other = null): array
    {
        $map = $this->labelMapForGroup($groupKey);

        return collect($values)
            ->flatMap(fn (mixed $value) => $this->expandListValue($value))
            ->map(function (string $value) use ($map, $other) {
                if ($other !== null) {
                    $resolved = $other($value);
                    if ($resolved !== null) {
                        return $resolved;
                    }
                }

                return $map[$value] ?? $this->humanizeOptionValue($value);
            })
            ->filter(fn (string $label) => $label !== '')
            ->values()
            ->all();
    }

    /**
     * @param  list<string>|list<mixed>  $values
     * @param  (callable(string): (?string))|null  $other
     */
    public function joinedLabelsForValues(string $groupKey, array $values, ?callable $other = null): ?string
    {
        $joined = implode(', ', $this->labelsForValues($groupKey, $values, $other));

        return $joined !== '' ? $joined : null;
    }

    /**
     * Human-readable teaching subjects for a user profile / application row.
     */
    public function subjectsLabelForUser(User $user): ?string
    {
        $raw = $user->getRawOriginal('subjects');
        if (! is_string($raw) || $raw === '') {
            $raw = is_string($user->subjects) ? $user->subjects : null;
        }

        $subjects = $user->decodedListField($raw);

        return $this->joinedLabelsForValues(
            RegistrationOptionGroup::KEY_SUBJECTS,
            $subjects,
            function (string $value) use ($user): ?string {
                if ($value === 'other' && filled($user->subjects_other)) {
                    return 'Other: '.$user->subjects_other;
                }

                return null;
            },
        );
    }

    public function teacherApplicationAlertBody(User $applicant): string
    {
        $subjects = $this->subjectsLabelForUser($applicant);

        return $applicant->name.' applied to teach'.($subjects !== null ? ' · '.$subjects : '').'. Open to review and approve.';
    }

    /**
     * Expand a single list entry that may itself be a JSON array string.
     *
     * @return list<string>
     */
    public function expandListValue(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return collect($value)
                ->flatMap(fn (mixed $item) => $this->expandListValue($item))
                ->values()
                ->all();
        }

        $value = (string) $value;
        $trimmed = ltrim($value);

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return collect($decoded)
                    ->flatMap(fn (mixed $item) => $this->expandListValue($item))
                    ->values()
                    ->all();
            }
        }

        return [$value];
    }

    public function humanizeOptionValue(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        return Str::title(str_replace(['-', '_'], ' ', $value));
    }

    /**
     * Taxonomy tree for student cascade + admin.
     *
     * @return list<array<string, mixed>>
     */
    public function taxonomyTree(bool $activeOnly = true): array
    {
        if (! RegistrationProgramme::query()->exists()) {
            $this->ensureDefaults();
        }

        $query = RegistrationProgramme::query()
            ->with(['levels' => function ($levels) use ($activeOnly) {
                if ($activeOnly) {
                    $levels->where('is_active', true);
                }
                $levels->orderBy('sort_order')->orderBy('id')
                    ->with(['subjects' => function ($subjects) use ($activeOnly) {
                        if ($activeOnly) {
                            $subjects->where('registration_options.is_active', true);
                        }
                    }]);
            }])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->get()
            ->map(function (RegistrationProgramme $programme) {
                return [
                    'id' => $programme->id,
                    'name' => $programme->name,
                    'slug' => $programme->slug,
                    'sort_order' => $programme->sort_order,
                    'is_active' => $programme->is_active,
                    'levels' => $programme->levels->map(function (RegistrationLevel $level) {
                        return [
                            'id' => $level->id,
                            'name' => $level->name,
                            'sort_order' => $level->sort_order,
                            'is_active' => $level->is_active,
                            'subject_ids' => $level->subjects->pluck('id')->values()->all(),
                            'subjects' => $level->subjects->map(fn (RegistrationOption $subject) => [
                                'id' => $subject->id,
                                'value' => $subject->value,
                                'label' => $subject->label,
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     subjects: list<array{id: int, value: string, label: string}>,
     *     qualifications: list<array{id: int, value: string, label: string}>,
     *     experience: list<array{id: int, value: string, label: string}>,
     *     curriculum_expertise: list<array{id: int, value: string, label: string}>,
     *     teaching_levels: list<array{id: int, value: string, label: string}>,
     *     taxonomy: list<array<string, mixed>>
     * }
     */
    public function publicPayload(): array
    {
        return [
            'subjects' => $this->optionsForGroup(RegistrationOptionGroup::KEY_SUBJECTS),
            'qualifications' => $this->optionsForGroup(RegistrationOptionGroup::KEY_QUALIFICATIONS),
            'experience' => $this->optionsForGroup(RegistrationOptionGroup::KEY_EXPERIENCE),
            'curriculum_expertise' => $this->optionsForGroup(RegistrationOptionGroup::KEY_CURRICULUM_EXPERTISE),
            'teaching_levels' => $this->optionsForGroup(RegistrationOptionGroup::KEY_TEACHING_LEVELS),
            'tuition_support_types' => $this->optionsForGroup(RegistrationOptionGroup::KEY_TUITION_SUPPORT),
            'timezones' => $this->optionsForGroup(RegistrationOptionGroup::KEY_TIMEZONES),
            'taxonomy' => $this->taxonomyTree(true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminPayload(): array
    {
        if (! RegistrationOptionGroup::query()->exists()) {
            $this->ensureDefaults();
        }

        $groups = RegistrationOptionGroup::query()
            ->with(['options' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->map(fn (RegistrationOptionGroup $group) => [
                'id' => $group->id,
                'key' => $group->key,
                'label' => $group->label,
                'options' => $group->options->map(fn (RegistrationOption $option) => [
                    'id' => $option->id,
                    'value' => $option->value,
                    'label' => $option->label,
                    'sort_order' => $option->sort_order,
                    'is_active' => $option->is_active,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'groups' => $groups,
            'taxonomy' => $this->taxonomyTree(false),
            'all_subjects' => $this->optionsForGroup(RegistrationOptionGroup::KEY_SUBJECTS),
        ];
    }

    public function syncLevelSubjects(RegistrationLevel $level, array $subjectIds): void
    {
        $sync = [];
        foreach (array_values($subjectIds) as $index => $subjectId) {
            $sync[(int) $subjectId] = ['sort_order' => $index];
        }
        $level->subjects()->sync($sync);
    }

    public function makeOptionValue(string $label): string
    {
        $normalized = str_replace(['–', '—', '&'], ['-', '-', 'and'], $label);

        return Str::slug($normalized) ?: Str::lower(Str::random(8));
    }
}
