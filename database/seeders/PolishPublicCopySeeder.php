<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\PlatformSetting;
use App\Support\CmsFrontPageDefaults;
use Illuminate\Database\Seeder;

/**
 * Idempotent: only replaces known placeholder strings when the DB still has the exact old text.
 * Preserves admin edits. Run: php artisan db:seed --class=PolishPublicCopySeeder
 */
class PolishPublicCopySeeder extends Seeder
{
    public function run(): void
    {
        $this->polishContentBlocks();
        $this->polishIbToIbdpLabels();
        $this->polishMissionVisionColorsForLightSection();
        $this->polishPageBodies();
        $this->polishFaqs();
        $this->polishBlog();
        $this->polishPlatformSettings();
    }

    /**
     * Mission/Vision sits under the dark hero — swap old light-on-dark text colors
     * to dark-on-light when the DB still has the previous palette.
     */
    protected function polishMissionVisionColorsForLightSection(): void
    {
        $page = CmsPage::query()->where('slug', 'home')->first();
        if ($page === null || ! is_array($page->content_blocks)) {
            return;
        }

        $blocks = $page->content_blocks;
        $swaps = [
            'missionVisionHeading.style.color' => ['from' => '#ffffff', 'to' => '#0f172a'],
            'missionTitle.style.color' => ['from' => '#22d3ee', 'to' => '#0369a1'],
            'missionBody.style.color' => ['from' => '#e2e8f0', 'to' => '#475569'],
            'visionTitle.style.color' => ['from' => '#fbbf24', 'to' => '#b45309'],
            'visionBody.style.color' => ['from' => '#e2e8f0', 'to' => '#475569'],
        ];

        $changed = false;
        foreach ($swaps as $path => $swap) {
            if (data_get($blocks, $path) === $swap['from']) {
                data_set($blocks, $path, $swap['to']);
                $changed = true;
            }
        }

        if ($changed) {
            $page->forceFill(['content_blocks' => $blocks])->save();
        }
    }

    protected function polishContentBlocks(): void
    {
        $replacements = [
            'home' => [
                'testimonialsLead.text' => [
                    'from' => 'Hear from students about live classes, clear schedules, and tutors who care.',
                    'to' => 'Hear from students about live classes, clear teaching, and real progress.',
                ],
                'finalLead.text' => [
                    'from' => 'Register as a student or apply to teach. Applications stay pending until an administrator approves them.',
                    'to' => 'Register as a student or apply to teach. Our team reviews each application so every learner gets the right match.',
                ],
                'heroLead.text' => [
                    'from' => 'Live tutoring for O Levels, IGCSE, A Levels, and IB — clear schedules, qualified tutors, personalised learning.',
                    'to' => 'Live tutoring for O Levels, IGCSE, A Levels, and IBDP — clear schedules, qualified tutors, personalised learning.',
                ],
                'heroBackground.alt' => [
                    'from' => 'Live online tutoring for O Levels, IGCSE, A Levels, IB and more',
                    'to' => 'Live online tutoring for O Levels, IGCSE, A Levels, IBDP and more',
                ],
                'heroBackgroundMobile.alt' => [
                    'from' => 'Live online tutoring for O Levels, IGCSE, A Levels, IB and more',
                    'to' => 'Live online tutoring for O Levels, IGCSE, A Levels, IBDP and more',
                ],
            ],
            'curriculum' => [
                'heroLead.text' => [
                    'from' => 'A calm tutoring portal built for live classes, clear schedules, and steady progress.',
                    'to' => 'Live tutoring built for clear schedules, trusted teachers, and steady progress.',
                ],
                'introBody.text' => [
                    'from' => 'Our curriculum covers foundational and advanced pathways across Qur’an studies and related subjects. Teachers and administrators coordinate course assignments so every student follows a clear plan with scheduled live practice.',
                    'to' => 'Our curriculum supports O Levels, IGCSE, A Levels, and IBDP with clear subject pathways. Teachers and our team coordinate course assignments so every student follows a focused plan with scheduled live practice.',
                ],
            ],
            'how-it-works' => [
                'closingHeading.text' => [
                    'from' => 'Everything in one portal',
                    'to' => 'Everything in one place',
                ],
                'closingBody.text' => [
                    'from' => 'Schedules, Meet links, alerts, and role-based dashboards stay in one calm place for families and teachers.',
                    'to' => 'Schedules, Meet links, alerts, and clear dashboards stay together so families and teachers stay aligned.',
                ],
            ],
            'privacy' => [
                'contactNote.text' => [
                    'from' => 'For privacy questions, use Contact support from the website footer or ask an administrator.',
                    'to' => 'For privacy questions, use Contact support from the website footer or email our team.',
                ],
            ],
            'terms' => [],
        ];

        foreach ($replacements as $slug => $fields) {
            $page = CmsPage::query()->where('slug', $slug)->first();
            if ($page === null || ! is_array($page->content_blocks)) {
                continue;
            }

            $blocks = $page->content_blocks;
            $changed = false;

            foreach ($fields as $dotPath => $swap) {
                $current = data_get($blocks, $dotPath);
                if ($current === $swap['from']) {
                    data_set($blocks, $dotPath, $swap['to']);
                    $changed = true;
                }
            }

            if ($slug === 'curriculum') {
                $changed = $this->replaceCurriculumSubjects($blocks) || $changed;
                $changed = $this->replaceExactItemText(
                    $blocks,
                    'levels',
                    'Advance',
                    'Move into deeper pathways when the learner is ready.',
                    'Move into deeper exam pathways as confidence and results grow.',
                ) || $changed;
            }

            if ($slug === 'how-it-works') {
                $changed = $this->replaceExactItemText(
                    $blocks,
                    'steps',
                    '1 · Enroll',
                    'Contact us or work with an administrator to create your account.',
                    'Register online or contact us — our team helps you get started quickly.',
                ) || $changed;
            }

            if ($slug === 'terms') {
                $changed = $this->replaceExactItemText(
                    $blocks,
                    'sections',
                    'Changes',
                    'Class recordings, assignments, and future features may be added as the platform grows.',
                    'We may update class tools such as recordings and assignments; continued use means you accept the current terms.',
                ) || $changed;
            }

            if ($changed) {
                $page->forceFill(['content_blocks' => $blocks])->save();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $blocks
     */
    protected function replaceCurriculumSubjects(array &$blocks): bool
    {
        $subjects = $blocks['subjects'] ?? null;
        if (! is_array($subjects) || $subjects === []) {
            return false;
        }

        $firstTitle = $subjects[0]['title']['text'] ?? $subjects[0]['title'] ?? null;
        if ($firstTitle !== 'Qur’an foundations') {
            return false;
        }

        $defaults = CmsFrontPageDefaults::blocks('curriculum');
        $blocks['subjects'] = $defaults['subjects'];

        return true;
    }

    /**
     * Rename public programme/subject cards from IB to IBDP when still on the old label.
     */
    protected function polishIbToIbdpLabels(): void
    {
        $maps = [
            'home' => 'programmes',
            'curriculum' => 'subjects',
        ];

        foreach ($maps as $slug => $listKey) {
            $page = CmsPage::query()->where('slug', $slug)->first();
            if ($page === null || ! is_array($page->content_blocks)) {
                continue;
            }

            $blocks = $page->content_blocks;
            $items = $blocks[$listKey] ?? null;
            if (! is_array($items)) {
                continue;
            }

            $changed = false;
            foreach ($items as $index => $item) {
                $title = is_array($item) ? ($item['title']['text'] ?? $item['title'] ?? null) : null;
                $body = is_array($item) ? ($item['body']['text'] ?? $item['body'] ?? null) : null;

                if ($title === 'IB') {
                    if (isset($blocks[$listKey][$index]['title']['text'])) {
                        $blocks[$listKey][$index]['title']['text'] = 'IBDP';
                    } else {
                        $blocks[$listKey][$index]['title'] = 'IBDP';
                    }
                    $changed = true;
                }

                if ($body === 'Balanced support for IB coursework, exams, and subject choices.') {
                    if (isset($blocks[$listKey][$index]['body']['text'])) {
                        $blocks[$listKey][$index]['body']['text'] = 'Balanced support for IBDP coursework, exams, and subject choices.';
                    } else {
                        $blocks[$listKey][$index]['body'] = 'Balanced support for IBDP coursework, exams, and subject choices.';
                    }
                    $changed = true;
                }
            }

            $intro = data_get($blocks, 'introBody.text');
            if ($intro === 'Our curriculum supports O Levels, IGCSE, A Levels, and IB with clear subject pathways. Teachers and our team coordinate course assignments so every student follows a focused plan with scheduled live practice.') {
                data_set($blocks, 'introBody.text', 'Our curriculum supports O Levels, IGCSE, A Levels, and IBDP with clear subject pathways. Teachers and our team coordinate course assignments so every student follows a focused plan with scheduled live practice.');
                $changed = true;
            }

            if ($changed) {
                $page->forceFill(['content_blocks' => $blocks])->save();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $blocks
     */
    protected function replaceExactItemText(
        array &$blocks,
        string $listKey,
        string $title,
        string $fromBody,
        string $toBody,
    ): bool {
        $items = $blocks[$listKey] ?? null;
        if (! is_array($items)) {
            return false;
        }

        $changed = false;
        foreach ($items as $index => $item) {
            $itemTitle = is_array($item)
                ? ($item['title']['text'] ?? $item['title'] ?? null)
                : null;
            $itemBody = is_array($item)
                ? ($item['body']['text'] ?? $item['body'] ?? null)
                : null;

            if ($itemTitle === $title && $itemBody === $fromBody) {
                if (isset($blocks[$listKey][$index]['body']['text'])) {
                    $blocks[$listKey][$index]['body']['text'] = $toBody;
                } elseif (isset($blocks[$listKey][$index]['body'])) {
                    $blocks[$listKey][$index]['body'] = $toBody;
                }
                $changed = true;
            }
        }

        return $changed;
    }

    protected function polishPageBodies(): void
    {
        $swaps = [
            [
                'slug' => 'curriculum',
                'from' => '<p>Our curriculum covers foundational and advanced pathways across Qur’an studies and related subjects.</p>
<p>Teachers and administrators coordinate course assignments so every student follows a clear plan with scheduled live practice.</p>',
                'to' => '<p>Our curriculum supports O Levels, IGCSE, A Levels, and IBDP with clear subject pathways.</p>
<p>Teachers and our team coordinate course assignments so every student follows a focused plan with scheduled live practice.</p>',
            ],
            [
                'slug' => 'how-it-works',
                'from' => '<li><strong>Enroll</strong> — Contact us or work with an administrator to create your account.</li>',
                'to' => '<li><strong>Enroll</strong> — Register online or contact us — our team helps you get started quickly.</li>',
            ],
            [
                'slug' => 'how-it-works',
                'from' => '<li><strong>Join live</strong> — Open your timetable and join Google Meet when class begins.</li>',
                'to' => '<li><strong>Join live</strong> — Open your timetable and use Join Meet in the portal when class begins.</li>',
            ],
            [
                'slug' => 'policies',
                'from' => '<p>Class schedules are set by our team and teachers. Students should join sessions on time using the provided Meet link.</p>',
                'to' => '<p>Class schedules are set by our team and teachers. Students should join on time with the portal Join Meet button — not by pasting an old Meet link.</p>',
            ],
        ];

        foreach ($swaps as $swap) {
            $page = CmsPage::query()->where('slug', $swap['slug'])->first();
            if ($page === null || $page->body === null) {
                continue;
            }

            if (str_contains($page->body, $swap['from'])) {
                $page->forceFill([
                    'body' => str_replace($swap['from'], $swap['to'], $page->body),
                ])->save();
            }
        }
    }

    protected function polishFaqs(): void
    {
        $faq = Faq::query()
            ->where('question', 'Who creates my account?')
            ->where('answer', 'In Phase 1, administrators create teacher and student accounts. Teacher self-registration arrives in a later phase.')
            ->first();

        if ($faq) {
            $faq->forceFill([
                'answer' => 'Students and teachers can register online. Our team reviews each application, and approved accounts unlock the learning portal.',
            ])->save();
        }

        $join = Faq::query()
            ->where('question', 'How do I join a class?')
            ->first();

        if ($join && in_array($join->answer, [
            'Sign in to the portal, open your timetable, and click Join Meet at the scheduled time.',
            'Sign in, open your timetable, and click Join Meet at the scheduled time.',
        ], true)) {
            $join->forceFill([
                'answer' => 'Sign in, open your timetable, and click Join Meet in the portal at the scheduled time. Always use that button so you get the current Meet room.',
            ])->save();
        }

        $scheduleOwn = Faq::query()
            ->where('question', 'Can teachers schedule their own sessions?')
            ->where('answer', 'Yes. Teachers can manage sessions for their assigned courses from the teacher timetable.')
            ->first();

        if ($scheduleOwn) {
            $scheduleOwn->forceFill([
                'answer' => 'Weekly timetables are set by admin on each course. Teachers use Timetable to join classes and review their schedule.',
            ])->save();
        }
    }

    protected function polishBlog(): void
    {
        $post = BlogPost::query()->where('slug', 'welcome-to-nmf-tutors')->first();
        if ($post === null) {
            return;
        }

        $from = 'This learning resources section will grow with guides, tips, and updates for families and tutors.';
        $to = 'This learning resources section shares guides, tips, and updates for families and tutors.';

        if (is_string($post->body) && str_contains($post->body, $from)) {
            $post->forceFill([
                'body' => str_replace($from, $to, $post->body),
            ])->save();
        }
    }

    protected function polishPlatformSettings(): void
    {
        $settings = PlatformSetting::query()->first();
        if ($settings === null) {
            return;
        }

        $payload = [];
        if ($settings->tagline === 'Aim high · Reach for the stars') {
            $payload['tagline'] = 'Live tutoring with clear schedules and focused learning.';
        }
        if ($settings->footer_text === 'Learning portal') {
            $payload['footer_text'] = 'Where Learning Meets Success!';
        }

        if ($payload !== []) {
            $settings->forceFill($payload)->save();
        }
    }
}
