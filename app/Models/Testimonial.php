<?php

namespace App\Models;

use App\Support\YouTubeUrl;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'detail',
        'quote',
        'youtube_url',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Testimonial>  $query
     * @return Builder<Testimonial>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function youtubeId(): ?string
    {
        return YouTubeUrl::id($this->youtube_url);
    }

    public function embedUrl(): ?string
    {
        $id = $this->youtubeId();

        return $id === null ? null : 'https://www.youtube-nocookie.com/embed/'.$id;
    }

    public function thumbnailUrl(): ?string
    {
        return YouTubeUrl::thumbnailUrl((string) $this->youtube_url);
    }

    /**
     * @return array{id: int, name: string, detail: string|null, quote: string|null, youtube_url: string, youtube_id: string|null, embed_url: string|null, thumbnail_url: string|null, sort_order: int, is_published: bool}
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'detail' => $this->detail,
            'quote' => $this->quote,
            'youtube_url' => $this->youtube_url,
            'youtube_id' => $this->youtubeId(),
            'embed_url' => $this->embedUrl(),
            'thumbnail_url' => $this->thumbnailUrl(),
            'sort_order' => $this->sort_order,
            'is_published' => $this->is_published,
        ];
    }

    /**
     * @return array{id: int, name: string, detail: string|null, quote: string|null, youtube_id: string|null, embed_url: string|null, thumbnail_url: string|null}
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'detail' => $this->detail,
            'quote' => $this->quote,
            'youtube_id' => $this->youtubeId(),
            'embed_url' => $this->embedUrl(),
            'thumbnail_url' => $this->thumbnailUrl(),
        ];
    }
}
