<?php

namespace App\Models;

use App\Enums\AdminRole;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Support\AvailabilityFormatter;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'notification_email',
    'phone',
    'city',
    'country',
    'degree_title',
    'age',
    'school_name',
    'parent_name',
    'parent_whatsapp',
    'student_whatsapp',
    'alternate_contact',
    'tuition_support_types',
    'preferred_days',
    'preferred_timing',
    'preferred_availability',
    'timezone',
    'additional_requirements',
    'level_other',
    'cv_path',
    'profile_photo_path',
    'password',
    'subjects',
    'subjects_other',
    'qualifications',
    'experience',
    'availability',
    'curriculum_expertise',
    'curriculum_other',
    'teaching_levels',
    'payment_arrangement',
    'hourly_rate_pkr',
    'monthly_rate_8h_pkr',
    'monthly_rate_12h_pkr',
    'agreed_teacher_agreement_at',
    'agreed_no_private_solicitation_at',
    'agreed_info_accurate_at',
    'registration_notes',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<UserFactory> */
    use CanResetPassword, HasApiTokens, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'portal_tour_completed_at' => 'datetime',
            'role' => Role::class,
            'admin_role' => AdminRole::class,
            'registration_status' => RegistrationStatus::class,
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
            'registration_reviewed_at' => 'datetime',
            'age' => 'integer',
            'tuition_support_types' => 'array',
            'preferred_days' => 'array',
            'preferred_availability' => 'array',
            'hourly_rate_pkr' => 'integer',
            'monthly_rate_8h_pkr' => 'integer',
            'monthly_rate_12h_pkr' => 'integer',
            'agreed_teacher_agreement_at' => 'datetime',
            'agreed_no_private_solicitation_at' => 'datetime',
            'agreed_info_accurate_at' => 'datetime',
        ];
    }

    public function setEmailAttribute(?string $value): void
    {
        $this->attributes['email'] = $this->normalizeEmailValue($value);
    }

    public function setNotificationEmailAttribute(?string $value): void
    {
        $normalized = $this->normalizeEmailValue($value);
        $this->attributes['notification_email'] = $normalized === '' ? null : $normalized;
    }

    /**
     * Prefer the personal/notification inbox for mail; auth still uses email.
     */
    public function routeNotificationForMail(): ?string
    {
        $notificationEmail = is_string($this->notification_email)
            ? trim($this->notification_email)
            : '';

        if ($notificationEmail !== '') {
            return $notificationEmail;
        }

        $email = is_string($this->email) ? trim($this->email) : '';

        return $email !== '' ? $email : null;
    }

    protected function normalizeEmailValue(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return Str::lower(trim($value));
    }

    /**
     * @return HasOne<HomeTeacher, $this>
     */
    public function homeTeacher(): HasOne
    {
        return $this->hasOne(HomeTeacher::class);
    }

    public function registrationReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registration_reviewed_by');
    }

    /**
     * @return HasOne<StudentRegistrationPreference, $this>
     */
    public function registrationPreference(): HasOne
    {
        return $this->hasOne(StudentRegistrationPreference::class);
    }

    /**
     * Decode JSON list columns; legacy free-text becomes a single entry.
     *
     * @return list<string>
     */
    public function decodedListField(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return array_values(array_map(
                static fn (mixed $item): string => (string) $item,
                array_filter($decoded, static fn (mixed $item): bool => $item !== null && $item !== ''),
            ));
        }

        return [$value];
    }

    public function isPendingTeacher(): bool
    {
        return $this->isTeacher() && $this->registration_status === RegistrationStatus::Pending;
    }

    public function isPendingStudent(): bool
    {
        return $this->isStudent() && $this->registration_status === RegistrationStatus::Pending;
    }

    public function approveRegistration(?User $reviewer = null, ?string $notes = null): void
    {
        $this->forceFill([
            'is_active' => true,
            'deactivated_at' => null,
            'registration_status' => RegistrationStatus::Approved,
            'registration_notes' => $notes,
            'registration_reviewed_at' => now(),
            'registration_reviewed_by' => $reviewer?->id,
        ])->save();
    }

    public function rejectRegistration(?User $reviewer = null, ?string $notes = null): void
    {
        $this->forceFill([
            'is_active' => false,
            'deactivated_at' => now(),
            'registration_status' => RegistrationStatus::Rejected,
            'registration_notes' => $notes,
            'registration_reviewed_at' => now(),
            'registration_reviewed_by' => $reviewer?->id,
        ])->save();
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole() === AdminRole::Super;
    }

    public function isSupportStaff(): bool
    {
        return $this->isAdmin() && $this->admin_role === AdminRole::Support;
    }

    public function canManageCms(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canManageCms();
    }

    public function canManageSettings(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canManageSettings();
    }

    public function canManageCustomFields(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canManageCustomFields();
    }

    public function canManageStaff(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canManageStaff();
    }

    public function canViewAuditLogs(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canViewAuditLogs();
    }

    public function canExportData(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canExportData();
    }

    public function canViewSystemHealth(): bool
    {
        return $this->isAdmin() && $this->resolvedAdminRole()->canViewSystemHealth();
    }

    public function isDeveloper(): bool
    {
        return $this->role === Role::Developer;
    }

    /**
     * Private developer console. Requires the hidden developer role + DEV_PORTAL_EMAILS allowlist.
     */
    public function canAccessDeveloperPortal(): bool
    {
        if (! $this->is_active || ! $this->isDeveloper()) {
            return false;
        }

        $email = strtolower(trim((string) $this->email));

        if ($email === '') {
            return false;
        }

        return in_array($email, config('nmf.developer_portal_emails', []), true);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeWithoutDevelopers(Builder $query): Builder
    {
        return $query->where('role', '!=', Role::Developer);
    }

    public function adminRoleLabel(): ?string
    {
        if (! $this->isAdmin()) {
            return null;
        }

        return $this->resolvedAdminRole()->label();
    }

    /**
     * Legacy admins may have a null admin_role (pre-RBAC). Treat them as Super.
     */
    public function resolvedAdminRole(): AdminRole
    {
        return $this->admin_role ?? AdminRole::Super;
    }

    public function isTeacher(): bool
    {
        return $this->role === Role::Teacher;
    }

    /**
     * @return list<array{day: string, start: string, end: string}>
     */
    public function availabilitySlots(): array
    {
        return AvailabilityFormatter::normalize($this->availability);
    }

    public function availabilityLabel(): string
    {
        return AvailabilityFormatter::display($this->availability);
    }

    public function availabilityOutsideWarning(CarbonInterface $startsAt, CarbonInterface $endsAt): ?string
    {
        $slots = $this->availabilitySlots();

        if ($slots === []) {
            return null;
        }

        if (AvailabilityFormatter::covers($startsAt, $endsAt, $slots)) {
            return null;
        }

        $label = $this->availabilityLabel();

        return "This class is outside {$this->name}'s registered availability"
            .($label !== '' ? " ({$label})" : '')
            .'.';
    }

    public function isStudent(): bool
    {
        return $this->role === Role::Student;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function deactivate(): void
    {
        $this->forceFill([
            'is_active' => false,
            'deactivated_at' => now(),
        ])->save();
    }

    public function activate(): void
    {
        $this->forceFill([
            'is_active' => true,
            'deactivated_at' => null,
        ])->save();
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function taughtCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_student', 'student_id')
            ->withTimestamps();
    }

    public function taughtSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class, 'teacher_id');
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
