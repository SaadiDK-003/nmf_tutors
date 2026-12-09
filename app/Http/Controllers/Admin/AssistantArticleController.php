<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssistantAudience;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAssistantArticleRequest;
use App\Http\Requests\Admin\UpdateAssistantArticleRequest;
use App\Models\AssistantArticle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AssistantArticleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/AssistantArticles', [
            'articles' => AssistantArticle::query()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
                ->map(fn (AssistantArticle $article) => [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'category' => $article->category,
                    'audience' => $article->audience->value,
                    'audience_label' => $article->audience->label(),
                    'body' => $article->body,
                    'is_active' => $article->is_active,
                    'sort_order' => $article->sort_order,
                    'updated_at' => $article->updated_at?->toIso8601String(),
                ]),
            'audiences' => collect(AssistantAudience::portalValues())
                ->map(fn (string $value) => AssistantAudience::from($value))
                ->map(fn (AssistantAudience $audience) => [
                    'value' => $audience->value,
                    'label' => $audience->label(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(StoreAssistantArticleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        AssistantArticle::query()->create($this->payload($data));

        return redirect()
            ->route('admin.assistant-articles.index')
            ->with('success', 'Assistant article created.');
    }

    public function update(UpdateAssistantArticleRequest $request, AssistantArticle $assistantArticle): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $assistantArticle->update($this->payload($data, $assistantArticle));

        return redirect()
            ->route('admin.assistant-articles.index')
            ->with('success', 'Assistant article updated.');
    }

    public function destroy(AssistantArticle $assistantArticle): RedirectResponse
    {
        abort_unless(auth()->user()?->canManageSettings(), 403);

        $assistantArticle->delete();

        return redirect()
            ->route('admin.assistant-articles.index')
            ->with('success', 'Assistant article deleted.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function payload(array $data, ?AssistantArticle $existing = null): array
    {
        $title = trim((string) $data['title']);
        $slug = trim((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            $slug = Str::slug($title);
        }

        if ($slug === '') {
            $slug = 'article-'.Str::lower(Str::random(6));
        }

        if ($existing === null || $existing->slug !== $slug) {
            $base = $slug;
            $i = 2;
            while (AssistantArticle::query()
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->where('slug', $slug)
                ->exists()) {
                $slug = $base.'-'.$i;
                $i++;
            }
        }

        return [
            'title' => $title,
            'slug' => $slug,
            'category' => trim((string) $data['category']),
            'audience' => $data['audience'],
            'body' => trim((string) $data['body']),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
