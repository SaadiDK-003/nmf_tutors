<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['uuid', 'user_id', 'guest_token', 'role_context'])]
class AssistantConversation extends Model
{
    protected static function booted(): void
    {
        static::creating(function (AssistantConversation $conversation): void {
            if (blank($conversation->uuid)) {
                $conversation->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<AssistantMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AssistantMessage::class)->orderBy('id');
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isOwnedBy(?User $user, ?string $guestToken): bool
    {
        if ($user !== null && $this->user_id !== null) {
            return (int) $this->user_id === (int) $user->id;
        }

        if ($user === null && $this->guest_token !== null && $guestToken !== null) {
            return hash_equals($this->guest_token, $guestToken);
        }

        return false;
    }
}
