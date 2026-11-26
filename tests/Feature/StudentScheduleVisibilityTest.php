<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentScheduleVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_timetable_shows_own_classes_without_raw_meet_link(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();

        $course = Course::query()->create([
            'title' => 'Quran Recital',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 2 Practice',
            'notes' => null,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHour(),
            'meet_link' => 'https://meet.google.com/xyz-abcd-efg',
            'meet_code' => 'xyz-abcd-efg',
            'meet_is_demo' => true,
            'status' => 'scheduled',
        ]);

        $this->actingAs($student)
            ->get('/student/schedule')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Schedule', false)
                ->has('sessions', 1)
                ->where('sessions.0.id', $session->id)
                ->where('sessions.0.has_meet', true)
                ->missing('sessions.0.meet_link')
                ->where('sessions.0.join_url', route('sessions.join', $session))
                ->where('sessions.0.teacher.name', $teacher->name)
                ->where('sessions.0.status', 'scheduled'));

        $this->actingAs($outsider)
            ->get('/student/schedule')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Schedule', false)
                ->has('sessions', 0));
    }

    public function test_admin_scheduling_page_includes_enrolled_students(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create(['name' => 'Sara Student']);

        $course = Course::query()->create([
            'title' => 'Foundations',
            'description' => null,
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Opening class',
            'notes' => null,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'meet_link' => 'https://meet.google.com/aaa-bbbb-ccc',
            'status' => 'scheduled',
        ]);

        $this->actingAs($admin)
            ->get('/admin/sessions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Sessions', false)
                ->has('sessions', 1)
                ->where('sessions.0.course.students.0.name', 'Sara Student')
                ->where('sessions.0.teacher.name', $teacher->name));
    }
}
