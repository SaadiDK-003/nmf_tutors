<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentRegistrationPreference extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'programme_id',
        'level_id',
        'subject_ids',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject_ids' => 'array',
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
     * @return BelongsTo<RegistrationProgramme, $this>
     */
    public function programme(): BelongsTo
    {
        return $this->belongsTo(RegistrationProgramme::class, 'programme_id');
    }

    /**
     * @return BelongsTo<RegistrationLevel, $this>
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(RegistrationLevel::class, 'level_id');
    }
}
