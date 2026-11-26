<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use App\Services\GoogleMeetService;
use App\Services\PlatformSettingsService;
use Illuminate\Database\Seeder;

class DemoPlatformSeeder extends Seeder
{
    public function run(): void
    {
        app(PlatformSettingsService::class)->current();

        User::query()->updateOrCreate(
            ['email' => 'admin@nmf.test'],
            [
                'name' => 'Platform Admin',
                'password' => 'password',
                'role' => Role::Admin,
                'admin_role' => AdminRole::Super,
                'is_active' => true,
                'deactivated_at' => null,
            ],
        );

        // Legacy admin rows created before RBAC should keep Super CMS access.
        User::query()
            ->where('role', Role::Admin)
            ->whereNull('admin_role')
            ->update(['admin_role' => AdminRole::Super]);

        if (config('nmf.feature_phase', 1) >= 2) {
            User::query()->updateOrCreate(
                ['email' => 'support@nmf.test'],
                [
                    'name' => 'Support Staff',
                    'password' => 'password',
                    'role' => Role::Admin,
                    'admin_role' => AdminRole::Support,
                    'is_active' => true,
                    'deactivated_at' => null,
                ],
            );
        }

        $teacher = User::query()->updateOrCreate(
            ['email' => 'teacher@nmf.test'],
            [
                'name' => 'Amina Teacher',
                'password' => 'password',
                'role' => Role::Teacher,
                'subjects' => 'Qur’an, Mathematics, English',
                'qualifications' => 'Ijazah in Qur’an; certified online educator.',
                'experience' => '8 years teaching foundations to children and adults.',
                'availability' => 'Weekday evenings and Saturday mornings',
                'registration_status' => null,
                'is_active' => true,
                'deactivated_at' => null,
            ],
        );

        $student = User::query()->updateOrCreate(
            ['email' => 'student@nmf.test'],
            [
                'name' => 'Omar Student',
                'password' => 'password',
                'role' => Role::Student,
                'is_active' => true,
                'deactivated_at' => null,
            ],
        );

        $day = now()->addDays(2)->startOfDay();

        $slots = [
            [
                'title' => 'Quran Foundations',
                'description' => 'Recital basics and weekly live practice.',
                'session' => 'Nazra practice',
                'startHour' => 10,
                'duration' => 60,
            ],
            [
                'title' => 'Mathematics',
                'description' => 'Core numeracy and problem solving.',
                'session' => 'Fractions workshop',
                'startHour' => 12,
                'duration' => 60,
            ],
            [
                'title' => 'English',
                'description' => 'Reading comprehension and speaking practice.',
                'session' => 'Story circle',
                'startHour' => 15,
                'duration' => 60,
            ],
        ];

        $meet = app(GoogleMeetService::class);

        foreach ($slots as $slot) {
            $course = Course::query()->updateOrCreate(
                [
                    'title' => $slot['title'],
                    'teacher_id' => $teacher->id,
                ],
                [
                    'description' => $slot['description'],
                ],
            );

            $course->students()->syncWithoutDetaching([$student->id]);

            $startsAt = $day->copy()->setTime($slot['startHour'], 0);
            $endsAt = $startsAt->copy()->addMinutes($slot['duration']);

            $existing = ClassSession::query()
                ->where('course_id', $course->id)
                ->where('title', $slot['session'])
                ->first();

            if ($existing) {
                $existing->update([
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => 'scheduled',
                ]);

                continue;
            }

            $room = $meet->createMeeting($slot['session'], $startsAt, $endsAt, $slot['description']);

            ClassSession::query()->create([
                'course_id' => $course->id,
                'teacher_id' => $teacher->id,
                'title' => $slot['session'],
                'notes' => $slot['description'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'meet_link' => $room['meet_link'],
                'meet_code' => $room['meet_code'],
                'google_event_id' => $room['google_event_id'],
                'meet_is_demo' => $room['meet_is_demo'],
                'status' => 'scheduled',
                'session_kind' => 'proper',
            ]);
        }
    }
}
