<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\Faq;
use App\Support\CmsFrontPageDefaults;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\PolishPublicCopySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolishPublicCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_front_page_defaults_use_exam_programmes_not_phase_one_or_quran_hero(): void
    {
        $home = CmsFrontPageDefaults::blocks('home');
        $curriculum = CmsFrontPageDefaults::blocks('curriculum');

        $this->assertSame(
            'Hear from students about live classes, clear teaching, and real progress.',
            $home['testimonialsLead']['text'],
        );
        $this->assertStringNotContainsString('Phase 1', $home['finalLead']['text']);
        $this->assertStringNotContainsString('administrator', $home['finalLead']['text']);

        $this->assertStringNotContainsString('Qur’an', $curriculum['introBody']['text']);
        $this->assertStringContainsString('O Levels', $curriculum['introBody']['text']);
        $this->assertSame('O Levels', $curriculum['subjects'][0]['title']['text']);
        $this->assertSame('IGCSE', $curriculum['subjects'][1]['title']['text']);
    }

    public function test_cms_content_seeder_faqs_drop_phase_one_language(): void
    {
        $this->seed(CmsContentSeeder::class);

        $faq = Faq::query()->where('question', 'Who creates my account?')->firstOrFail();

        $this->assertStringNotContainsString('Phase 1', $faq->answer);
        $this->assertStringContainsString('register online', strtolower($faq->answer));
    }

    public function test_polish_seeder_replaces_only_exact_placeholder_copy(): void
    {
        $this->seed(CmsContentSeeder::class);

        $home = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $blocks = $home->content_blocks;
        $blocks['testimonialsLead']['text'] = 'Hear from students about live classes, clear schedules, and tutors who care.';
        $blocks['finalLead']['text'] = 'Custom admin wording that must stay.';
        $home->forceFill(['content_blocks' => $blocks])->save();

        Faq::query()->where('question', 'Who creates my account?')->update([
            'answer' => 'In Phase 1, administrators create teacher and student accounts. Teacher self-registration arrives in a later phase.',
        ]);

        $this->seed(PolishPublicCopySeeder::class);

        $home->refresh();
        $this->assertSame(
            'Hear from students about live classes, clear teaching, and real progress.',
            $home->content_blocks['testimonialsLead']['text'],
        );
        $this->assertSame(
            'Custom admin wording that must stay.',
            $home->content_blocks['finalLead']['text'],
        );

        $faq = Faq::query()->where('question', 'Who creates my account?')->firstOrFail();
        $this->assertStringNotContainsString('Phase 1', $faq->answer);
    }
}
