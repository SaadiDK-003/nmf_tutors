<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\User;
use App\Support\CmsFrontPageDefaults;
use Illuminate\Database\Seeder;

class CmsContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'title' => 'NMF Tutors',
                'slug' => 'home',
                'nav_label' => 'Home',
                'sort_order' => 0,
                'excerpt' => 'Live tutoring for O Levels, IGCSE, A Levels, and IBDP.',
                'body' => '',
                'show_in_nav' => false,
            ],
            [
                'title' => 'About NMF Tutors',
                'slug' => 'about',
                'nav_label' => 'About',
                'sort_order' => 10,
                'excerpt' => 'A focused tutoring platform built for clarity, live classes, and steady progress.',
                'body' => <<<'HTML'
<p>NMF Tutors connects students with dedicated teachers through scheduled live classes, clear timetables, and a focused learning experience.</p>
<p>We focus on dependable session planning, transparent communication, and a professional online classroom experience.</p>
HTML,
            ],
            [
                'title' => 'Curriculum & Subjects',
                'slug' => 'curriculum',
                'nav_label' => 'Curriculum',
                'sort_order' => 20,
                'excerpt' => 'Structured subjects and guided pathways tailored to each learner.',
                'body' => <<<'HTML'
<p>Our curriculum supports O Levels, IGCSE, A Levels, and IBDP with clear subject pathways.</p>
<p>Teachers and our team coordinate course assignments so every student follows a focused plan with scheduled live practice.</p>
HTML,
            ],
            [
                'title' => 'How It Works',
                'slug' => 'how-it-works',
                'nav_label' => 'How it works',
                'sort_order' => 30,
                'excerpt' => 'Enroll, get assigned, join live classes, and track your timetable.',
                'body' => <<<'HTML'
<ol>
<li><strong>Enroll</strong> — Register online or contact us — our team helps you get started quickly.</li>
<li><strong>Get assigned</strong> — We match teachers and students into courses.</li>
<li><strong>Join live</strong> — Open your timetable and use Join Meet in the portal when class begins.</li>
<li><strong>Stay notified</strong> — Receive reminders for upcoming sessions.</li>
</ol>
HTML,
            ],
            [
                'title' => 'Policies',
                'slug' => 'policies',
                'nav_label' => 'Policies',
                'sort_order' => 50,
                'excerpt' => 'Operational policies for scheduling, attendance, and platform use.',
                'body' => <<<'HTML'
<p>Class schedules are set by our team and teachers. Students should join on time with the portal Join Meet button — not by pasting an old Meet link.</p>
<p>Account access is role-based. Please keep login credentials private and contact support if you need help.</p>
HTML,
            ],
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy',
                'nav_label' => 'Privacy',
                'sort_order' => 60,
                'excerpt' => 'How we handle personal information on the NMF Tutors platform.',
                'body' => <<<'HTML'
<p>We collect account details needed to run tutoring services: name, email, role, schedule information, and messages you send through contact forms.</p>
<p>Data is used to operate classes, send notifications, and improve the learning experience. Contact support for privacy questions.</p>
HTML,
            ],
            [
                'title' => 'Terms & Conditions',
                'slug' => 'terms',
                'nav_label' => 'Terms',
                'sort_order' => 70,
                'excerpt' => 'Terms governing use of the NMF Tutors website and learning platform.',
                'body' => <<<'HTML'
<p>By using NMF Tutors you agree to use the platform for legitimate learning and teaching purposes only.</p>
<p>Accounts may be deactivated for misuse. We may update class tools such as recordings and assignments; continued use means you accept the current terms.</p>
HTML,
            ],
        ];

        foreach ($pages as $page) {
            $showInNav = array_key_exists('show_in_nav', $page)
                ? (bool) $page['show_in_nav']
                : true;

            CmsPage::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    ...$page,
                    'meta_title' => $page['title'],
                    'meta_description' => $page['excerpt'],
                    'is_published' => true,
                    'show_in_nav' => $showInNav,
                    'content_blocks' => CmsFrontPageDefaults::supports($page['slug'])
                        ? CmsFrontPageDefaults::blocks($page['slug'])
                        : null,
                ],
            );
        }

        $faqs = [
            [
                'question' => 'How do I join a class?',
                'answer' => 'Sign in, open your timetable, and click Join Meet in the portal at the scheduled time. Always use that button so you get the current Meet room.',
                'sort_order' => 1,
            ],
            [
                'question' => 'Who creates my account?',
                'answer' => 'Students and teachers can register online. Our team reviews each application, and approved accounts unlock the learning portal.',
                'sort_order' => 2,
            ],
            [
                'question' => 'What if I forget my password?',
                'answer' => 'Use Forgot password on the sign-in page to receive a reset link by email.',
                'sort_order' => 3,
            ],
            [
                'question' => 'Can teachers schedule their own sessions?',
                'answer' => 'Weekly timetables are set by admin on each course. Teachers use Timetable to join classes and review their schedule.',
                'sort_order' => 4,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::query()->updateOrCreate(
                ['question' => $faq['question']],
                [...$faq, 'is_published' => true],
            );
        }

        $author = User::query()->where('email', 'admin@nmf.test')->first()
            ?? User::factory()->admin()->create(['email' => 'admin@nmf.test']);

        BlogPost::query()->updateOrCreate(
            ['slug' => 'welcome-to-nmf-tutors'],
            [
                'author_id' => $author->id,
                'title' => 'Welcome to NMF Tutors',
                'excerpt' => 'How our live tutoring helps students and teachers stay aligned.',
                'body' => <<<'HTML'
<p>NMF Tutors is built around scheduled live classes, clear assignments between teachers and students, and a calm learning experience.</p>
<p>This learning resources section shares guides, tips, and updates for families and tutors.</p>
HTML,
                'meta_title' => 'Welcome to NMF Tutors',
                'meta_description' => 'An introduction to NMF Tutors live learning.',
                'status' => 'published',
                'published_at' => now()->subDays(2),
            ],
        );

        BlogPost::query()->updateOrCreate(
            ['slug' => 'preparing-for-your-first-live-class'],
            [
                'author_id' => $author->id,
                'title' => 'Preparing for your first live class',
                'excerpt' => 'A short checklist before you join Google Meet for the first time.',
                'body' => <<<'HTML'
<p>Check your timetable, test your microphone, and use the portal Join Meet button a few minutes early.</p>
<p>Have your materials ready and join from a quiet space so the session stays focused.</p>
HTML,
                'meta_title' => 'Preparing for your first live class',
                'meta_description' => 'Checklist for joining your first NMF Tutors live session.',
                'status' => 'published',
                'published_at' => now()->subDay(),
            ],
        );
    }
}
