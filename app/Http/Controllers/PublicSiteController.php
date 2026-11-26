<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\HomeTeacher;
use App\Models\Testimonial;
use App\Services\RegistrationCatalogService;
use App\Support\CmsFrontPageDefaults;
use App\Support\PublicMediaUrl;
use Database\Seeders\HomeTeacherSeeder;
use Inertia\Inertia;
use Inertia\Response;

class PublicSiteController extends Controller
{
    public function home(?RegistrationCatalogService $catalogs = null): Response
    {
        $catalogs ??= app(RegistrationCatalogService::class);
        $defaults = CmsFrontPageDefaults::blocks('home');

        $page = CmsPage::query()->firstOrCreate(
            ['slug' => 'home'],
            [
                'title' => $defaults['heroTitle']['text'] ?? 'NMF Tutors',
                'nav_label' => 'Home',
                'excerpt' => $defaults['heroLead']['text'] ?? null,
                'body' => '',
                'meta_title' => $defaults['heroTitle']['text'] ?? 'NMF Tutors',
                'meta_description' => $defaults['heroLead']['text'] ?? null,
                'is_published' => true,
                'show_in_nav' => false,
                'sort_order' => 0,
                'content_blocks' => $defaults,
            ],
        );

        $contentBlocks = PublicMediaUrl::localizeTree(
            CmsFrontPageDefaults::merge('home', $page->content_blocks),
        );

        $catalogPayload = $catalogs->publicPayload();

        $teamTeachers = $this->teamTeachersForHome($contentBlocks);

        $videoTestimonials = Testimonial::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Testimonial $row) => $row->toPublicArray())
            ->values()
            ->all();

        $featuredPosts = BlogPost::query()
            ->published()
            ->limit(3)
            ->get(['id', 'title', 'slug', 'excerpt', 'published_at']);

        return Inertia::render('Public/Home', [
            'cmsPage' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
                'content_blocks' => $contentBlocks,
            ],
            'canEditCms' => auth()->user()?->canManageCms() ?? false,
            'videoTestimonials' => $videoTestimonials,
            'teamTeachers' => $teamTeachers,
            'featuredPosts' => $featuredPosts,
            'demoCatalogs' => [
                'taxonomy' => $catalogPayload['taxonomy'] ?? [],
                'subjects' => $catalogPayload['subjects'] ?? [],
            ],
        ]);
    }

    /**
     * Prefer portal-managed teachers; never blank the homepage if the table was not seeded yet.
     *
     * @param  array<string, mixed>  $contentBlocks
     * @return list<array<string, mixed>>
     */
    protected function teamTeachersForHome(array $contentBlocks): array
    {
        // First visit after migrate: restore the known teacher profiles + photos automatically.
        if (HomeTeacher::query()->doesntExist()) {
            app(HomeTeacherSeeder::class)->run();
        }

        $fromPortal = HomeTeacher::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomeTeacher $row) => $row->toPublicCardArray())
            ->values()
            ->all();

        if ($fromPortal !== []) {
            return $fromPortal;
        }

        // Table has rows but none published — respect hide, do not resurrect CMS copies.
        if (HomeTeacher::query()->exists()) {
            return [];
        }

        $fallback = $contentBlocks['teachers'] ?? [];

        if (! is_array($fallback)) {
            return [];
        }

        return collect(array_values($fallback))
            ->filter(fn ($teacher) => is_array($teacher) && filled($teacher['name']['text'] ?? null))
            ->values()
            ->map(function (array $teacher, int $index): array {
                return [
                    'id' => $index + 1,
                    'name' => $teacher['name'],
                    'subjects' => $teacher['subjects'] ?? CmsFrontPageDefaults::text('', '1rem', 'DM Sans', '#0369a1'),
                    'qualifications' => $teacher['qualifications'] ?? CmsFrontPageDefaults::text('', '1rem', 'DM Sans', '#475569'),
                    'experience' => $teacher['experience'] ?? CmsFrontPageDefaults::text('', '1rem', 'DM Sans', '#64748b'),
                    'photo' => $teacher['photo'] ?? ['src' => null, 'alt' => ''],
                ];
            })
            ->all();
    }

    public function page(string $slug): Response
    {
        if ($slug === 'home') {
            abort(404);
        }

        if (CmsFrontPageDefaults::supports($slug)) {
            $defaults = CmsFrontPageDefaults::blocks($slug);
            $fallbackTitle = $defaults['heroTitle']['text'] ?? str($slug)->replace('-', ' ')->title()->toString();

            $page = CmsPage::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $fallbackTitle,
                    'nav_label' => $fallbackTitle,
                    'excerpt' => $defaults['heroLead']['text'] ?? null,
                    'body' => '',
                    'meta_title' => $fallbackTitle,
                    'meta_description' => $defaults['heroLead']['text'] ?? null,
                    'is_published' => true,
                    'show_in_nav' => true,
                    'sort_order' => 10,
                    'content_blocks' => $defaults,
                ],
            );

            abort_unless($page->is_published, 404);

            $title = filled($page->title) ? $page->title : $fallbackTitle;

            return Inertia::render('Public/EditableCmsPage', [
                'cmsPage' => [
                    'id' => $page->id,
                    'title' => $title,
                    'slug' => $page->slug,
                    'meta_title' => $page->meta_title ?: $title,
                    'meta_description' => $page->meta_description ?: ($page->excerpt ?: null),
                    'content_blocks' => PublicMediaUrl::localizeTree(
                        CmsFrontPageDefaults::merge($slug, $page->content_blocks),
                    ),
                ],
                'canEditCms' => auth()->user()?->canManageCms() ?? false,
            ]);
        }

        $page = CmsPage::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        // Use cmsPage — never "page" — so it cannot collide with Inertia's page object
        // during client-side visits (blank main / header+footer only).
        return Inertia::render('Public/Page', [
            'cmsPage' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'nav_label' => $page->nav_label,
                'excerpt' => $page->excerpt,
                'body' => $page->body ?? '',
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
            ],
        ]);
    }

    public function faqs(): Response
    {
        return Inertia::render('Public/Faqs', [
            'faqs' => Faq::query()->published()->get(['id', 'question', 'answer']),
        ]);
    }

    public function blogIndex(): Response
    {
        return Inertia::render('Public/Blog/Index', [
            'posts' => BlogPost::query()
                ->published()
                ->paginate(9)
                ->through(fn (BlogPost $post) => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'excerpt' => $post->excerpt,
                    'published_at' => $post->published_at?->toIso8601String(),
                ]),
        ]);
    }

    public function blogShow(string $slug): Response
    {
        $post = BlogPost::query()
            ->published()
            ->where('slug', $slug)
            ->with('author:id,name')
            ->firstOrFail();

        return Inertia::render('Public/Blog/Show', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'body' => $post->body,
                'meta_title' => $post->meta_title,
                'meta_description' => $post->meta_description,
                'published_at' => $post->published_at?->toIso8601String(),
                'author' => $post->author?->only(['id', 'name']),
            ],
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('Public/Contact');
    }

    public function teacherAgreement(): Response
    {
        return Inertia::render('Public/TeacherAgreement', [
            'pdfUrl' => asset('docs/nmf-tutors-teacher-agreement.pdf'),
        ]);
    }
}
