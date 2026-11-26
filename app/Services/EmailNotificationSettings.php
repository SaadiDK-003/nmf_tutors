<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class EmailNotificationSettings
{
    public const CACHE_KEY = 'platform.settings.email_notifications';

    /**
     * @return array<string, bool>
     */
    public function defaults(): array
    {
        return [
            'admin.teacher_application_received' => true,
            'admin.student_application_received' => true,
            'admin.support_ticket_opened' => true,
            'admin.support_ticket_reply' => true,
            'teacher.support_ticket_reply' => true,
            'admin.makeup_requested' => true,

            'teacher.portal_approved' => true,
            'teacher.portal_created_home' => true,
            'teacher.application_rejected' => true,

            'student.portal_approved' => true,
            'student.missed_class' => true,

            'teacher.course_schedule_set' => false,
            'student.course_schedule_set' => false,
            'teacher.class_scheduled' => false,
            'student.class_scheduled' => false,
            'teacher.makeup_scheduled' => true,
            'student.makeup_scheduled' => true,
            'teacher.class_rescheduled' => false,
            'student.class_rescheduled' => false,

            'student.assignment_published' => true,
            'teacher.assignment_submitted' => true,
            'student.assignment_feedback' => true,

            'reminder.mail.teacher.24h' => false,
            'reminder.mail.teacher.1h' => true,
            'reminder.mail.teacher.10m' => true,
            'reminder.mail.student.24h' => false,
            'reminder.mail.student.1h' => true,
            'reminder.mail.student.10m' => true,
        ];
    }

    /**
     * UI catalog for the admin page.
     *
     * @return list<array{id: string, title: string, description: string, items: list<array<string, mixed>>}>
     */
    public function catalog(): array
    {
        return [
            [
                'id' => 'admin_alerts',
                'title' => 'Admin alerts',
                'description' => 'Emails sent once to the Admin alert inbox (not to each admin login email). Portal alerts still reach every active admin.',
                'items' => [
                    [
                        'key' => 'admin.teacher_application_received',
                        'label' => 'New teacher application',
                        'description' => 'When someone submits the public teacher registration form.',
                    ],
                    [
                        'key' => 'admin.student_application_received',
                        'label' => 'New student application',
                        'description' => 'When someone submits the public student registration form.',
                    ],
                    [
                        'key' => 'admin.support_ticket_opened',
                        'label' => 'Support ticket opened',
                        'description' => 'When a teacher opens a support ticket.',
                    ],
                    [
                        'key' => 'admin.support_ticket_reply',
                        'label' => 'Support ticket reply (to admin)',
                        'description' => 'When a teacher replies on a support ticket.',
                    ],
                    [
                        'key' => 'admin.makeup_requested',
                        'label' => 'Makeup class requested',
                        'description' => 'When a student asks for a makeup after missing a class (emails admins and the session teacher). This is the request — not the scheduled makeup itself.',
                    ],
                ],
            ],
            [
                'id' => 'teacher_account',
                'title' => 'Teacher account emails',
                'description' => 'Credential and application outcome emails to teachers.',
                'items' => [
                    [
                        'key' => 'teacher.portal_approved',
                        'label' => 'Teacher account approved',
                        'description' => 'Welcome email with temporary password after application approval.',
                    ],
                    [
                        'key' => 'teacher.portal_created_home',
                        'label' => 'Home teacher account created',
                        'description' => 'When admin creates a home-teacher portal login.',
                    ],
                    [
                        'key' => 'teacher.application_rejected',
                        'label' => 'Teacher application rejected',
                        'description' => 'When admin rejects a teacher application.',
                    ],
                    [
                        'key' => 'teacher.support_ticket_reply',
                        'label' => 'Support ticket reply (to teacher)',
                        'description' => 'When an admin replies on the teacher’s support ticket.',
                    ],
                ],
            ],
            [
                'id' => 'student_account',
                'title' => 'Student account emails',
                'description' => 'Credential emails to students.',
                'items' => [
                    [
                        'key' => 'student.portal_approved',
                        'label' => 'Student account approved',
                        'description' => 'Welcome email with temporary password after application approval.',
                    ],
                ],
            ],
            [
                'id' => 'schedule_classes',
                'title' => 'Schedule & class emails',
                'description' => 'Higher-volume emails when timetables or sessions change. Separate teacher vs student.',
                'items' => [
                    [
                        'key' => 'teacher.course_schedule_set',
                        'label' => 'Weekly timetable saved → teachers',
                        'description' => 'When an active weekly timetable is saved for a course.',
                    ],
                    [
                        'key' => 'student.course_schedule_set',
                        'label' => 'Weekly timetable saved → students',
                        'description' => 'When an active weekly timetable is saved for a course.',
                    ],
                    [
                        'key' => 'teacher.class_scheduled',
                        'label' => 'Class scheduled → teachers',
                        'description' => 'When a non-makeup class session is created (for example from automation). Portal alerts still appear either way.',
                    ],
                    [
                        'key' => 'student.class_scheduled',
                        'label' => 'Class scheduled → students',
                        'description' => 'When a non-makeup class session is created. Portal alerts still appear either way.',
                    ],
                    [
                        'key' => 'teacher.makeup_scheduled',
                        'label' => 'Makeup class scheduled → teachers',
                        'description' => 'When admin schedules a makeup / one-off class from Scheduling. Portal alerts still appear either way.',
                    ],
                    [
                        'key' => 'student.makeup_scheduled',
                        'label' => 'Makeup class scheduled → students',
                        'description' => 'When admin schedules a makeup / one-off class from Scheduling. Portal alerts still appear either way.',
                    ],
                    [
                        'key' => 'teacher.class_rescheduled',
                        'label' => 'Class rescheduled → teachers',
                        'description' => 'When admin moves a class session.',
                    ],
                    [
                        'key' => 'student.class_rescheduled',
                        'label' => 'Class rescheduled → students',
                        'description' => 'When admin moves a class session.',
                    ],
                    [
                        'key' => 'student.missed_class',
                        'label' => 'Missed class → students',
                        'description' => 'When a teacher marks the student absent for a class. Portal Missed alerts still appear either way.',
                    ],
                ],
            ],
            [
                'id' => 'assignments',
                'title' => 'Assignment emails',
                'description' => 'Coursework publish, submit, and feedback emails. Portal assignment pages still work either way.',
                'items' => [
                    [
                        'key' => 'student.assignment_published',
                        'label' => 'Assignment published → students',
                        'description' => 'When a teacher or admin publishes coursework for enrolled or targeted students.',
                    ],
                    [
                        'key' => 'teacher.assignment_submitted',
                        'label' => 'Assignment submitted → teacher',
                        'description' => 'When a student submits or updates work on an assignment.',
                    ],
                    [
                        'key' => 'student.assignment_feedback',
                        'label' => 'Assignment feedback → student',
                        'description' => 'When a teacher returns feedback on a submission.',
                    ],
                ],
            ],
            [
                'id' => 'reminders',
                'title' => 'Class reminders',
                'description' => 'These toggles only control reminder emails. Portal alerts always send for every window.',
                'items' => [
                    [
                        'label' => 'Email teachers for reminders',
                        'description' => 'Choose which class reminder emails teachers receive.',
                        'children' => [
                            [
                                'key' => 'reminder.mail.teacher.24h',
                                'label' => '24 hours before class',
                                'description' => 'Email teachers about ~24 hours before class.',
                            ],
                            [
                                'key' => 'reminder.mail.teacher.1h',
                                'label' => '1 hour before class',
                                'description' => 'Email teachers about ~1 hour before class.',
                            ],
                            [
                                'key' => 'reminder.mail.teacher.10m',
                                'label' => '10 minutes before class',
                                'description' => 'Email teachers about ~10 minutes before class.',
                            ],
                        ],
                    ],
                    [
                        'label' => 'Email students for reminders',
                        'description' => 'Choose which class reminder emails students receive.',
                        'children' => [
                            [
                                'key' => 'reminder.mail.student.24h',
                                'label' => '24 hours before class',
                                'description' => 'Email students about ~24 hours before class.',
                            ],
                            [
                                'key' => 'reminder.mail.student.1h',
                                'label' => '1 hour before class',
                                'description' => 'Email students about ~1 hour before class.',
                            ],
                            [
                                'key' => 'reminder.mail.student.10m',
                                'label' => '10 minutes before class',
                                'description' => 'Email students about ~10 minutes before class.',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function all(): array
    {
        $cached = Cache::rememberForever(self::CACHE_KEY, function () {
            $stored = PlatformSetting::query()->value('email_notifications');
            $stored = is_array($stored) ? $stored : [];

            $merged = $this->defaults();

            foreach ($merged as $key => $default) {
                if (array_key_exists($key, $stored)) {
                    $merged[$key] = filter_var($stored[$key], FILTER_VALIDATE_BOOLEAN);

                    continue;
                }

                if (preg_match('/^reminder\.mail\.(teacher|student)\.(24h|1h|10m)$/', $key, $matches) !== 1) {
                    continue;
                }

                $role = $matches[1];
                $window = $matches[2];
                $legacyWindowKey = 'reminder.window.'.$window;
                $legacyRoleMailKey = 'reminder.mail.'.$role;

                if (! array_key_exists($legacyWindowKey, $stored) && ! array_key_exists($legacyRoleMailKey, $stored)) {
                    continue;
                }

                $legacyWindowDefaults = [
                    '24h' => false,
                    '1h' => true,
                    '10m' => true,
                ];

                $windowOn = array_key_exists($legacyWindowKey, $stored)
                    ? filter_var($stored[$legacyWindowKey], FILTER_VALIDATE_BOOLEAN)
                    : $legacyWindowDefaults[$window];
                $roleMailOn = array_key_exists($legacyRoleMailKey, $stored)
                    ? filter_var($stored[$legacyRoleMailKey], FILTER_VALIDATE_BOOLEAN)
                    : true;

                $merged[$key] = $windowOn && $roleMailOn;
            }

            return $merged;
        });

        // New default keys still appear after deploy even if an older cache entry exists.
        return array_replace($this->defaults(), array_intersect_key($cached, $this->defaults()));
    }

    public function enabled(string $key): bool
    {
        $all = $this->all();

        return (bool) ($all[$key] ?? $this->defaults()[$key] ?? false);
    }

    public function mailAllowed(string $key): bool
    {
        return $this->enabled($key);
    }

    public function reminderMailAllowedFor(User $user, string $window): bool
    {
        if ($user->isTeacher()) {
            return $this->enabled('reminder.mail.teacher.'.$window);
        }

        if ($user->isStudent()) {
            return $this->enabled('reminder.mail.student.'.$window);
        }

        return false;
    }

    /**
     * Role-aware schedule/class mail keys.
     */
    public function scheduleMailAllowed(string $type, User $user): bool
    {
        $role = $user->isTeacher() ? 'teacher' : ($user->isStudent() ? 'student' : null);

        if ($role === null) {
            return false;
        }

        return $this->enabled($role.'.'.$type);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): void
    {
        $settings = app(PlatformSettingsService::class)->current();
        $next = $this->defaults();

        foreach ($next as $key => $default) {
            if (array_key_exists($key, $values)) {
                $next[$key] = filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
            } else {
                $next[$key] = $this->enabled($key);
            }
        }

        $settings->forceFill([
            'email_notifications' => $next,
        ])->save();

        Cache::forget(self::CACHE_KEY);
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Payload for the Inertia admin page.
     *
     * @return array{
     *     toggles: array<string, bool>,
     *     catalog: list<array<string, mixed>>,
     *     locked: list<array{label: string, description: string}>,
     *     admin_alert_email: string
     * }
     */
    public function adminPayload(): array
    {
        return [
            'toggles' => $this->all(),
            'catalog' => $this->catalog(),
            'locked' => [
                [
                    'label' => 'Password reset',
                    'description' => 'Always sent when someone uses Forgot password. Cannot be disabled.',
                ],
            ],
            'admin_alert_email' => app(AdminAlertNotifier::class)->alertEmail() ?? AdminAlertNotifier::DEFAULT_ALERT_EMAIL,
        ];
    }
}
