<?php

namespace App\Models;

use App\Support\AvailabilityFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array{
     *     id: int,
     *     action: string,
     *     action_label: string,
     *     action_tone: string,
     *     subject_label: string|null,
     *     details: list<array{label: string, value: string}>,
     *     ip_address: string|null,
     *     created_at: string|null,
     *     user: array{id: int, name: string}|null
     * }
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'action_label' => $this->actionLabel(),
            'action_tone' => $this->actionTone(),
            'subject_label' => $this->subjectLabel(),
            'details' => $this->detailRows(),
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at?->toIso8601String(),
            'user' => $this->user
                ? [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                ]
                : null,
        ];
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'user.created' => 'User created',
            'user.updated' => 'User updated',
            'user.activated' => 'User activated',
            'user.deactivated' => 'User deactivated',
            'teacher.applied' => 'Teacher applied',
            'teacher.approved' => 'Teacher approved',
            'teacher.rejected' => 'Teacher rejected',
            'student.applied' => 'Student applied',
            'student.approved' => 'Student approved',
            'student.rejected' => 'Student rejected',
            'export.users' => 'Users exported',
            'export.sessions' => 'Sessions exported',
            'export.teacher-applications' => 'Teacher applications exported',
            'export.student-applications' => 'Student applications exported',
            'export.enrollments' => 'Enrollments exported',
            'export.reports' => 'Reports exported',
            'student.notification_email_updated' => 'Student notification email updated',
            'session.scheduled' => 'Session scheduled',
            'session.rescheduled' => 'Session rescheduled',
            'session.recording_added' => 'Recording added',
            'session.recording_removed' => 'Recording removed',
            default => Str::headline(str_replace('.', ' ', (string) $this->action)),
        };
    }

    public function actionTone(): string
    {
        return match (true) {
            str_ends_with((string) $this->action, '.rejected'),
            str_ends_with((string) $this->action, '.deactivated'),
            str_ends_with((string) $this->action, '.removed') => 'rose',
            str_ends_with((string) $this->action, '.approved'),
            str_ends_with((string) $this->action, '.activated'),
            str_ends_with((string) $this->action, '.created'),
            str_ends_with((string) $this->action, '.applied'),
            str_ends_with((string) $this->action, '.scheduled'),
            str_ends_with((string) $this->action, '.added') => 'emerald',
            default => 'sky',
        };
    }

    public function subjectLabel(): ?string
    {
        if (blank($this->subject_type) || blank($this->subject_id)) {
            return null;
        }

        $subject = $this->relationLoaded('subject') ? $this->getRelation('subject') : null;

        if ($subject instanceof User) {
            return filled($subject->name) ? $subject->name : 'User #'.$subject->id;
        }

        if ($subject instanceof ClassSession) {
            return 'Class session #'.$subject->id;
        }

        if ($subject instanceof SessionRecording) {
            return 'Recording #'.$subject->id;
        }

        $short = class_basename((string) $this->subject_type);

        $human = match ($short) {
            'User' => 'User',
            'ClassSession' => 'Class session',
            'SessionRecording' => 'Recording',
            default => Str::headline(Str::snake($short)),
        };

        return $human.' #'.$this->subject_id;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public function detailRows(): array
    {
        $properties = $this->properties;

        if (! is_array($properties) || $properties === []) {
            return [];
        }

        $rows = [];
        $subjectLabel = strtolower((string) ($this->subjectLabel() ?? ''));
        $seenValues = [];

        foreach ($properties as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            // Name already appears as the subject line — do not repeat it as a chip.
            if ((string) $key === 'name') {
                continue;
            }

            if (is_bool($value)) {
                $formatted = $value ? 'Yes' : 'No';
            } elseif ((string) $key === 'time_slots' && is_array($value)) {
                $formatted = AvailabilityFormatter::format($value);
            } elseif ((string) $key === 'days_of_week' && is_array($value)) {
                $formatted = collect($value)
                    ->map(fn ($day) => AvailabilityFormatter::DAY_LABELS[(string) $day] ?? Str::title((string) $day))
                    ->filter()
                    ->implode(', ');
            } elseif (is_array($value)) {
                $formatted = collect($value)
                    ->map(function ($item) {
                        if (is_scalar($item)) {
                            return (string) $item;
                        }

                        // Nested objects (e.g. schedule slots) — never dump raw JSON in the admin UI.
                        if (is_array($item) && isset($item['day'], $item['start'], $item['end'])) {
                            $day = AvailabilityFormatter::DAY_LABELS[(string) $item['day']] ?? Str::title((string) $item['day']);

                            return trim($day.' '.$item['start'].'–'.$item['end']);
                        }

                        return null;
                    })
                    ->filter()
                    ->implode(', ');
            } else {
                $formatted = (string) $value;
            }

            if ($formatted === '') {
                continue;
            }

            $normalized = strtolower($formatted);

            if ($subjectLabel !== '' && str_contains($subjectLabel, $normalized)) {
                continue;
            }

            if (isset($seenValues[$normalized])) {
                continue;
            }

            $seenValues[$normalized] = true;

            $rows[] = [
                'label' => $this->propertyLabel((string) $key),
                'value' => $formatted,
            ];
        }

        return $rows;
    }

    protected function propertyLabel(string $key): string
    {
        return match ($key) {
            'email' => 'Email',
            'role' => 'Role',
            'admin_role' => 'Admin role',
            'notes' => 'Notes',
            'name' => 'Name',
            'status' => 'Status',
            'subjects' => 'Subjects',
            'programme' => 'Programme',
            'class_level' => 'Class / level',
            'city' => 'City',
            'parent_whatsapp' => 'Parent WhatsApp',
            'review_url' => 'Open application',
            'time_slots' => 'Time slots',
            'days_of_week' => 'Days',
            default => Str::headline(str_replace('_', ' ', $key)),
        };
    }
}
