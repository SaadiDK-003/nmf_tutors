<?php

namespace App\Models;

use App\Support\PublicMediaUrl;
use Database\Factories\HomeTeacherFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class HomeTeacher extends Model
{
    /** @use HasFactory<HomeTeacherFactory> */
    use HasFactory;

    public const DISK_PUBLIC_ROOT = 'public_root';

    public const DISK_STORAGE = 'public';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'subjects',
        'qualifications',
        'experience',
        'photo_path',
        'photo_disk',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<HomeTeacher>  $query
     * @return Builder<HomeTeacher>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function photoUrl(): string
    {
        $path = ltrim((string) $this->photo_path, '/');

        if ($this->photo_disk === self::DISK_PUBLIC_ROOT) {
            return PublicMediaUrl::asset($path);
        }

        return PublicMediaUrl::storage($path);
    }

    public function deleteStoredPhoto(): void
    {
        if ($this->photo_disk !== self::DISK_STORAGE || blank($this->photo_path)) {
            return;
        }

        Storage::disk(self::DISK_STORAGE)->delete($this->photo_path);
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     subjects: string|null,
     *     qualifications: string|null,
     *     experience: string|null,
     *     photo_url: string,
     *     photo_path: string,
     *     photo_disk: string,
     *     sort_order: int,
     *     is_published: bool,
     *     user_id: int|null,
     *     portal_email: string|null,
     *     has_portal_account: bool
     * }
     */
    public function toAdminArray(): array
    {
        $this->loadMissing('user:id,email,is_active');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'subjects' => $this->subjects,
            'qualifications' => $this->qualifications,
            'experience' => $this->experience,
            'photo_url' => $this->photoUrl(),
            'photo_path' => $this->photo_path,
            'photo_disk' => $this->photo_disk,
            'sort_order' => $this->sort_order,
            'is_published' => $this->is_published,
            'user_id' => $this->user_id,
            'portal_email' => $this->user?->email,
            'has_portal_account' => $this->user_id !== null,
        ];
    }

    /**
     * Shape expected by homepage TeacherCard / profile dialog.
     *
     * @return array{id: int, name: array{text: string, style: array<string, string>}, subjects: array{text: string, style: array<string, string>}, qualifications: array{text: string, style: array<string, string>}, experience: array{text: string, style: array<string, string>}, photo: array{src: string, alt: string}}
     */
    public function toPublicCardArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->textNode($this->name, '1.25rem', 'Fraunces', '#0f172a'),
            'subjects' => $this->textNode((string) ($this->subjects ?? ''), '1rem', 'DM Sans', '#0369a1'),
            'qualifications' => $this->textNode((string) ($this->qualifications ?? ''), '1rem', 'DM Sans', '#475569'),
            'experience' => $this->textNode((string) ($this->experience ?? ''), '1rem', 'DM Sans', '#64748b'),
            'photo' => [
                'src' => $this->photoUrl(),
                'alt' => $this->name,
            ],
        ];
    }

    /**
     * @return array{text: string, style: array{fontSize: string, fontFamily: string, color: string, textAlign: string}}
     */
    protected function textNode(string $text, string $fontSize, string $fontFamily, string $color): array
    {
        return [
            'text' => $text,
            'style' => [
                'fontSize' => $fontSize,
                'fontFamily' => $fontFamily,
                'color' => $color,
                'textAlign' => 'left',
            ],
        ];
    }
}
