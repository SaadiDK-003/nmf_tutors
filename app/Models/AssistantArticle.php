<?php

namespace App\Models;

use App\Enums\AssistantAudience;
use Database\Factories\AssistantArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'slug', 'category', 'audience', 'body', 'is_active', 'sort_order'])]
class AssistantArticle extends Model
{
    /** @use HasFactory<AssistantArticleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => AssistantAudience::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<AssistantArticle>  $query
     * @return Builder<AssistantArticle>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<AssistantArticle>  $query
     * @return Builder<AssistantArticle>
     */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->where(function (Builder $builder) use ($audience): void {
            $builder->where('audience', AssistantAudience::All->value)
                ->orWhere('audience', $audience);
        });
    }
}
