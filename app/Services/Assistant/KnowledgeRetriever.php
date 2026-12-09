<?php

namespace App\Services\Assistant;

use App\Models\AssistantArticle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KnowledgeRetriever
{
    /**
     * @return Collection<int, AssistantArticle>
     */
    public function retrieve(string $question, string $audience, int $limit = 5): Collection
    {
        $question = trim($question);

        if ($question === '') {
            return collect();
        }

        $query = AssistantArticle::query()
            ->active()
            ->forAudience($audience);

        $driver = Schema::getConnection()->getDriverName();
        $results = collect();

        if ($driver === 'mysql') {
            $safe = $this->fullTextTerms($question);

            if ($safe !== '') {
                $results = (clone $query)
                    ->whereRaw('MATCH(title, body, category) AGAINST (? IN BOOLEAN MODE)', [$safe])
                    ->orderByDesc('sort_order')
                    ->limit($limit)
                    ->get();
            }
        }

        if ($results->isEmpty()) {
            $tokens = $this->likeTokens($question);

            if ($tokens === []) {
                $results = $query->orderByDesc('sort_order')->limit($limit)->get();
            } else {
                $results = $query
                    ->where(function ($builder) use ($tokens): void {
                        foreach ($tokens as $token) {
                            $like = '%'.$token.'%';
                            $builder->orWhere('title', 'like', $like)
                                ->orWhere('body', 'like', $like)
                                ->orWhere('category', 'like', $like);
                        }
                    })
                    ->orderByDesc('sort_order')
                    ->limit($limit)
                    ->get();
            }
        }

        return $results;
    }

    /**
     * @param  Collection<int, AssistantArticle>  $articles
     */
    public function formatContext(Collection $articles): string
    {
        if ($articles->isEmpty()) {
            return '';
        }

        return $articles
            ->map(function (AssistantArticle $article, int $index): string {
                return sprintf(
                    "[%d] Title: %s\nCategory: %s\nAudience: %s\n%s",
                    $index + 1,
                    $article->title,
                    $article->category,
                    $article->audience->value,
                    Str::limit(strip_tags($article->body), 1800, '')
                );
            })
            ->implode("\n\n---\n\n");
    }

    protected function fullTextTerms(string $question): string
    {
        $tokens = preg_split('/\s+/', Str::lower($question)) ?: [];

        $terms = collect($tokens)
            ->map(fn (string $token): string => preg_replace('/[^a-z0-9_-]/i', '', $token) ?? '')
            ->filter(fn (string $token): bool => strlen($token) >= 3)
            ->unique()
            ->take(8)
            ->map(fn (string $token): string => '+'.$token.'*')
            ->values()
            ->all();

        return implode(' ', $terms);
    }

    /**
     * @return list<string>
     */
    protected function likeTokens(string $question): array
    {
        $tokens = preg_split('/\s+/', Str::lower($question)) ?: [];

        return collect($tokens)
            ->map(fn (string $token): string => preg_replace('/[^a-z0-9_-]/i', '', $token) ?? '')
            ->filter(fn (string $token): bool => strlen($token) >= 3)
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }
}
