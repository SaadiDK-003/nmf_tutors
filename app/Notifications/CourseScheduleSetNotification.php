<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\CourseWeeklySchedule;
use App\Models\User;
use App\Support\AvailabilityFormatter;
use App\Support\GatesOutboundMail;
use App\Support\NmfMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CourseScheduleSetNotification extends Notification
{
    use GatesOutboundMail;
    use Queueable;

    public function __construct(
        public Course $course,
        public CourseWeeklySchedule $schedule,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->withOptionalRoleMail(['database'], $notifiable, 'course_schedule_set');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $course = $this->course->loadMissing('teacher');
        $isStaff = $notifiable instanceof User && ($notifiable->isAdmin() || $notifiable->isTeacher());

        $details = [
            'Course' => $course->title,
            'Schedule' => $this->scheduleSummary(),
            'Teacher' => $course->teacher?->name,
        ];

        if ($isStaff && filled($course->default_meet_link)) {
            $details['Google Meet'] = $course->default_meet_link;
        }

        return NmfMail::message(
            subject: 'Weekly schedule: '.$course->title,
            recipientName: (string) $notifiable->name,
            intro: 'The weekly class timetable for '.$course->title.' has been set.',
            details: $details,
            actionText: 'Open timetable',
            actionUrl: url($this->timetablePath($notifiable)),
            nextStep: $isStaff
                ? null
                : 'Use the same Meet room for every class — join from your timetable 10 minutes before start.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $course = $this->course->loadMissing('teacher');
        $isStaff = $notifiable instanceof User && ($notifiable->isAdmin() || $notifiable->isTeacher());

        return [
            'type' => 'course_schedule_set',
            'title' => 'Weekly schedule updated',
            'body' => $course->title.' · '.$this->scheduleSummary(),
            'course_id' => $course->id,
            'meet_link' => $isStaff ? $course->default_meet_link : null,
            'action_url' => $this->timetablePath($notifiable),
            'action_label' => 'Open timetable',
            'course' => $course->title,
        ];
    }

    protected function scheduleSummary(): string
    {
        $slots = $this->schedule->normalizedTimeSlots();

        if ($slots === []) {
            $days = collect($this->schedule->normalizedDays())
                ->map(fn (string $day) => AvailabilityFormatter::DAY_LABELS[$day] ?? strtoupper($day))
                ->implode(', ');
            $start = substr((string) $this->schedule->start_time, 0, 5);
            $end = substr((string) $this->schedule->end_time, 0, 5);

            return trim($days.' · '.$start.'–'.$end, ' ·');
        }

        $groups = [];
        $current = null;

        foreach ($slots as $slot) {
            $window = $slot['start'].'–'.$slot['end'];

            if ($current === null) {
                $current = [
                    'days' => [$slot['day']],
                    'window' => $window,
                ];

                continue;
            }

            $lastDay = $current['days'][array_key_last($current['days'])];
            $lastIndex = array_search($lastDay, AvailabilityFormatter::DAY_ORDER, true);
            $nextIndex = array_search($slot['day'], AvailabilityFormatter::DAY_ORDER, true);
            $isConsecutive = is_int($lastIndex) && is_int($nextIndex) && $nextIndex === $lastIndex + 1;

            if ($current['window'] === $window && $isConsecutive) {
                $current['days'][] = $slot['day'];

                continue;
            }

            $groups[] = $current;
            $current = [
                'days' => [$slot['day']],
                'window' => $window,
            ];
        }

        if ($current !== null) {
            $groups[] = $current;
        }

        if (count($groups) === 1) {
            $days = collect($groups[0]['days'])
                ->map(fn (string $day) => AvailabilityFormatter::DAY_LABELS[$day] ?? strtoupper($day))
                ->implode(', ');

            return $days.' · '.$groups[0]['window'];
        }

        return collect($groups)
            ->map(function (array $group): string {
                $labels = collect($group['days'])
                    ->map(fn (string $day) => AvailabilityFormatter::DAY_LABELS[$day] ?? strtoupper($day))
                    ->values();

                $dayLabel = match ($labels->count()) {
                    1 => $labels->first(),
                    2 => $labels->get(0).' & '.$labels->get(1),
                    default => $labels->first().'–'.$labels->last(),
                };

                return $dayLabel.' '.$group['window'];
            })
            ->implode(' · ');
    }

    protected function timetablePath(object $notifiable): string
    {
        if ($notifiable instanceof User) {
            return match (true) {
                $notifiable->isTeacher() => '/teacher/sessions',
                $notifiable->isAdmin() => '/admin/sessions',
                default => '/student/schedule',
            };
        }

        return '/student/schedule';
    }
}
