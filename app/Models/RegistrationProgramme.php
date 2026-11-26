<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegistrationProgramme extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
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
     * @return HasMany<RegistrationLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(RegistrationLevel::class, 'programme_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<RegistrationLevel, $this>
     */
    public function activeLevels(): HasMany
    {
        return $this->levels()->where('is_active', true);
    }
}
