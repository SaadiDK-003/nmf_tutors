<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RegistrationOption extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'group_id',
        'value',
        'label',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RegistrationOptionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(RegistrationOptionGroup::class, 'group_id');
    }

    /**
     * @return BelongsToMany<RegistrationLevel, $this>
     */
    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(RegistrationLevel::class, 'registration_level_subject', 'subject_option_id', 'level_id')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    /**
     * @return array{id: int, value: string, label: string, sort_order: int, is_active: bool}
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'value' => $this->value,
            'label' => $this->label,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }
}
