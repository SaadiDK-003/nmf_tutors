<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_reports_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Report Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Report Session',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/demo',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports', false)
                ->has('engagement')
                ->has('tutorWorkload')
                ->has('attendanceTrends')
                ->has('filters')
                ->has('students')
                ->where('studentAttendance', null)
                ->where('engagement.sessions_completed', 1)
                ->where('engagement.sessions_completion_pct', 100)
                ->where('engagement.attendance_present', 1)
                ->where('engagement.attendance_present_pct', 100)
                ->where('tutorWorkload.0.teacher_id', $teacher->id)
                ->where('tutorWorkload.0.completion_pct', 100));
    }

    public function test_admin_can_filter_reports_by_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Date Filter Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $inRange = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'In range',
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(3)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/in-range',
            'meet_is_demo' => true,
        ]);

        ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Out of range',
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDays(40)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/out-range',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $inRange->id,
            'student_id' => $student->id,
            'status' => 'absent',
            'marked_by' => $teacher->id,
        ]);

        $from = now()->subDays(7)->toDateString();
        $to = now()->toDateString();

        $this->actingAs($admin)
            ->get('/admin/reports?from='.$from.'&to='.$to)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports', false)
                ->where('filters.from', $from)
                ->where('filters.to', $to)
                ->where('engagement.sessions_total', 1)
                ->where('engagement.attendance_marks', 1)
                ->where('engagement.attendance_present', 0));
    }

    public function test_admin_can_view_student_attendance_record(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Tutor A']);
        $student = User::factory()->student()->create(['name' => 'Child Student']);
        $other = User::factory()->student()->create();
        $course = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$student->id, $other->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Algebra',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/algebra',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $other->id,
            'status' => 'absent',
            'marked_by' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->get('/admin/reports?student_id='.$student->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports', false)
                ->where('filters.student_id', $student->id)
                ->where('studentAttendance.student.id', $student->id)
                ->where('studentAttendance.student.name', 'Child Student')
                ->where('studentAttendance.label', 'Child Student')
                ->where('studentAttendance.present', 1)
                ->where('studentAttendance.absent', 0)
                ->where('studentAttendance.total', 1)
                ->where('studentAttendance.present_pct', 100)
                ->has('studentAttendance.rows', 1)
                ->where('studentAttendance.rows.0.title', 'Algebra')
                ->where('studentAttendance.rows.0.status', 'present')
                ->where('studentAttendance.rows.0.course_title', 'Math'));
    }

    public function test_admin_can_filter_student_attendance_by_course(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Tutor A']);
        $student = User::factory()->student()->create(['name' => 'Multi Course Student']);
        $math = Course::query()->create([
            'title' => 'Math',
            'teacher_id' => $teacher->id,
        ]);
        $english = Course::query()->create([
            'title' => 'English',
            'teacher_id' => $teacher->id,
        ]);
        $math->students()->attach($student->id);
        $english->students()->attach($student->id);

        $mathSession = ClassSession::query()->create([
            'course_id' => $math->id,
            'teacher_id' => $teacher->id,
            'title' => 'Algebra',
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDays(3)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/math',
            'meet_is_demo' => true,
        ]);
        $englishSession = ClassSession::query()->create([
            'course_id' => $english->id,
            'teacher_id' => $teacher->id,
            'title' => 'Essay',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/english',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $mathSession->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);
        SessionAttendance::query()->create([
            'class_session_id' => $englishSession->id,
            'student_id' => $student->id,
            'status' => 'absent',
            'marked_by' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->get('/admin/reports?student_id='.$student->id.'&course_id='.$math->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports', false)
                ->where('filters.student_id', $student->id)
                ->where('filters.course_id', $math->id)
                ->where('studentAttendance.total', 1)
                ->where('studentAttendance.present', 1)
                ->where('studentAttendance.absent', 0)
                ->has('studentAttendance.rows', 1)
                ->where('studentAttendance.rows.0.course_title', 'Math')
                ->where('studentAttendance.rows.0.title', 'Algebra')
                ->where('studentAttendance.label', 'Multi Course Student · Math'));
    }

    public function test_admin_can_filter_attendance_by_course_only(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $studentA = User::factory()->student()->create(['name' => 'Student A']);
        $studentB = User::factory()->student()->create(['name' => 'Student B']);
        $math = Course::query()->create([
            'title' => 'Math Only Course',
            'teacher_id' => $teacher->id,
        ]);
        $english = Course::query()->create([
            'title' => 'English Only Course',
            'teacher_id' => $teacher->id,
        ]);
        $math->students()->attach([$studentA->id, $studentB->id]);
        $english->students()->attach($studentA->id);

        $mathSession = ClassSession::query()->create([
            'course_id' => $math->id,
            'teacher_id' => $teacher->id,
            'title' => 'Math Class',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/math-only',
            'meet_is_demo' => true,
        ]);
        $englishSession = ClassSession::query()->create([
            'course_id' => $english->id,
            'teacher_id' => $teacher->id,
            'title' => 'English Class',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/english-only',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $mathSession->id,
            'student_id' => $studentA->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);
        SessionAttendance::query()->create([
            'class_session_id' => $mathSession->id,
            'student_id' => $studentB->id,
            'status' => 'absent',
            'marked_by' => $teacher->id,
        ]);
        SessionAttendance::query()->create([
            'class_session_id' => $englishSession->id,
            'student_id' => $studentA->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->get('/admin/reports?course_id='.$math->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports', false)
                ->where('filters.course_id', $math->id)
                ->where('filters.student_id', null)
                ->where('studentAttendance.course.title', 'Math Only Course')
                ->where('studentAttendance.student', null)
                ->where('studentAttendance.total', 2)
                ->where('studentAttendance.present', 1)
                ->where('studentAttendance.absent', 1)
                ->has('studentAttendance.rows', 2));
    }

    public function test_invalid_student_id_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($admin)
            ->get('/admin/reports?student_id='.$teacher->id)
            ->assertSessionHasErrors('student_id');
    }

    public function test_reports_reject_end_date_before_start_date(): void
    {
        $admin = User::factory()->admin()->create();
        $from = now()->toDateString();
        $to = now()->subDays(3)->toDateString();

        $this->actingAs($admin)
            ->get('/admin/reports?from='.$from.'&to='.$to)
            ->assertSessionHasErrors('to');
    }

    public function test_reports_reject_future_end_date(): void
    {
        $admin = User::factory()->admin()->create();
        $from = now()->subDays(7)->toDateString();
        $to = now()->addDay()->toDateString();

        $this->actingAs($admin)
            ->get('/admin/reports?from='.$from.'&to='.$to)
            ->assertSessionHasErrors('to');
    }

    public function test_reports_reject_range_longer_than_366_days(): void
    {
        $admin = User::factory()->admin()->create();
        $from = now()->subDays(400)->toDateString();
        $to = now()->toDateString();

        $this->actingAs($admin)
            ->get('/admin/reports?from='.$from.'&to='.$to)
            ->assertSessionHasErrors('to');
    }

    public function test_reports_require_both_dates_when_one_is_provided(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/reports?from='.now()->subDays(7)->toDateString())
            ->assertSessionHasErrors('to');
    }

    public function test_teacher_cannot_view_admin_reports(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/reports')
            ->assertForbidden();
    }
}
