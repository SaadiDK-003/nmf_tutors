<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationFormField extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'role',
        'source',
        'system_key',
        'custom_field_id',
        'label_override',
        'is_visible',
        'is_required',
        'sort_order',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
            'meta' => 'array',
        ];
    }

    public function customField(): BelongsTo
    {
        return $this->belongsTo(CustomField::class);
    }

    /**
     * @param  Builder<RegistrationFormField>  $query
     * @return Builder<RegistrationFormField>
     */
    public function scopeForRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    /**
     * @param  Builder<RegistrationFormField>  $query
     * @return Builder<RegistrationFormField>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isLockedSystemField(): bool
    {
        return $this->source === 'system'
            && in_array($this->system_key, ['email', 'password', 'password_confirmation', 'teacher_agreements'], true);
    }
}
