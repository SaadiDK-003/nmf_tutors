<?php

namespace App\Models;

use App\Enums\SessionKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ClassSession extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'teacher_id',
        'title',
        'notes',
        'topic_covered',
        'lesson_summary',
        'tutor_feedback',
        'starts_at',
        'ends_at',
        'meet_link',
        'meet_code',
        'google_event_id',
        'meet_is_demo',
        'status',
        'session_kind',
        'source',
        'is_time_override',
        'occurrence_date',
        'reminder_24h_sent_at',
        'reminder_1h_sent_at',
        'reminder_10m_sent_at',
        'teacher_joined_at',
        'teacher_attendance_override',
        'teacher_attendance_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'meet_is_demo' => 'boolean',
            'session_kind' => SessionKind::class,
            'is_time_override' => 'boolean',
            'occurrence_date' => 'date',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_1h_sent_at' => 'datetime',
            'reminder_10m_sent_at' => 'datetime',
            'teacher_joined_at' => 'datetime',
        ];
    }

    /**
     * Portal Join Meet (or admin override) for payroll / dispute ledger.
     *
     * @return 'present'|'upcoming'|'pending'|'absent'
     */
    public function teacherAttendanceStatus(): string
    {
        $override = $this->teacher_attendance_override;

        if (in_array($override, ['present', 'absent'], true)) {
            return $override;
        }

        if ($this->teacher_joined_at !== null) {
            return 'present';
        }

        // Not started yet — do not call this a miss or “still going”.
        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return 'upcoming';
        }

        // Started and not ended — waiting for Join Meet during the live window.
        if ($this->ends_at !== null && $this->ends_at->isFuture()) {
            return 'pending';
        }

        return 'absent';
    }

    public function teacherWasPresent(): bool
    {
        return $this->teacherAttendanceStatus() === 'present';
    }

    public function teacherAttendanceIsPending(): bool
    {
        return $this->teacherAttendanceStatus() === 'pending';
    }

    public function teacherAttendanceIsUpcoming(): bool
    {
        return $this->teacherAttendanceStatus() === 'upcoming';
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function recordings(): HasMany
    {
        return $this->hasMany(SessionRecording::class);
    }

    public function formatWhen(): string
    {
        return $this->starts_at
            ->timezone(config('app.timezone'))
            ->format('D, M j, Y g:i A');
    }

    /**
     * Recipients who should be notified about this class.
     *
     * @return Collection<int, User>
     */
    public function notifiableParticipants(): Collection
    {
        $this->loadMissing(['teacher', 'course.students']);

        return collect([$this->teacher])
            ->merge($this->course?->students ?? [])
            ->filter()
            ->unique('id')
            ->values();
    }
}
