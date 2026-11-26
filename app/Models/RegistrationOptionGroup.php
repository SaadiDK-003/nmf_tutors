<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegistrationOptionGroup extends Model
{
    public const KEY_SUBJECTS = 'subjects';

    public const KEY_QUALIFICATIONS = 'qualifications';

    public const KEY_EXPERIENCE = 'experience';

    public const KEY_CURRICULUM_EXPERTISE = 'curriculum_expertise';

    public const KEY_TEACHING_LEVELS = 'teaching_levels';

    public const KEY_TUITION_SUPPORT = 'tuition_support_types';

    public const KEY_TIMEZONES = 'timezones';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'label',
    ];

    /**
     * @return HasMany<RegistrationOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(RegistrationOption::class, 'group_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<RegistrationOption, $this>
     */
    public function activeOptions(): HasMany
    {
        return $this->options()->where('is_active', true);
    }
}
