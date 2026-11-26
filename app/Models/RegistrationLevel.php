<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RegistrationLevel extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'programme_id',
        'name',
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
     * @return BelongsTo<RegistrationProgramme, $this>
     */
    public function programme(): BelongsTo
    {
        return $this->belongsTo(RegistrationProgramme::class, 'programme_id');
    }

    /**
     * @return BelongsToMany<RegistrationOption, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(RegistrationOption::class, 'registration_level_subject', 'level_id', 'subject_option_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
