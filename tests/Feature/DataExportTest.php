<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_users_csv(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Export Super Admin', 'email' => 'export-super@example.com']);
        User::factory()->student()->create(['name' => 'Export Student']);
        User::factory()->support()->create(['name' => 'Export Support']);

        $response = $this->actingAs($admin)->get('/admin/exports?resource=users&format=csv');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('Export Student', $content);
        $this->assertStringContainsString('Export Support', $content);
        $this->assertStringContainsString('Name', $content);
        $this->assertStringNotContainsString('Export Super Admin', $content);
        $this->assertStringNotContainsString('export-super@example.com', $content);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'export.users',
        ]);
        $this->assertSame(1, AuditLog::query()->where('action', 'export.users')->count());
    }

    public function test_admin_can_export_reports_pdf(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/exports?resource=reports&format=pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_student_attendance_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Export Tutor']);
        $student = User::factory()->student()->create(['name' => 'Attendance Child']);
        $course = Course::query()->create([
            'title' => 'Export Math',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Week 1',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/export',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);

        $response = $this->actingAs($admin)->get(
            '/admin/exports?resource=reports&format=csv&student_id='.$student->id,
        );

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Date', $content);
        $this->assertStringContainsString('Status', $content);
        $this->assertStringContainsString('Export Math', $content);
        $this->assertStringContainsString('Week 1', $content);
        $this->assertStringContainsString('present', $content);
        $this->assertStringContainsString('Export Tutor', $content);
    }

    public function test_admin_can_export_student_attendance_csv_filtered_by_course(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Export Tutor']);
        $student = User::factory()->student()->create(['name' => 'Attendance Child']);
        $math = Course::query()->create([
            'title' => 'Export Math',
            'teacher_id' => $teacher->id,
        ]);
        $english = Course::query()->create([
            'title' => 'Export English',
            'teacher_id' => $teacher->id,
        ]);
        $math->students()->attach($student->id);
        $english->students()->attach($student->id);

        $mathSession = ClassSession::query()->create([
            'course_id' => $math->id,
            'teacher_id' => $teacher->id,
            'title' => 'Math Week 1',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/math-export',
            'meet_is_demo' => true,
        ]);
        $englishSession = ClassSession::query()->create([
            'course_id' => $english->id,
            'teacher_id' => $teacher->id,
            'title' => 'English Week 1',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/english-export',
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

        $response = $this->actingAs($admin)->get(
            '/admin/exports?resource=reports&format=csv&student_id='.$student->id.'&course_id='.$math->id,
        );

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Export Math', $content);
        $this->assertStringContainsString('Math Week 1', $content);
        $this->assertStringContainsString('present', $content);
        $this->assertStringNotContainsString('Export English', $content);
        $this->assertStringNotContainsString('English Week 1', $content);
    }

    public function test_admin_can_export_course_only_attendance_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create(['name' => 'Export Tutor']);
        $student = User::factory()->student()->create(['name' => 'Course Only Child']);
        $course = Course::query()->create([
            'title' => 'Course Only Math',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach($student->id);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Course Only Week',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addHour(),
            'status' => 'completed',
            'meet_link' => 'https://meet.google.com/course-only',
            'meet_is_demo' => true,
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
            'marked_by' => $teacher->id,
        ]);

        $response = $this->actingAs($admin)->get(
            '/admin/exports?resource=reports&format=csv&course_id='.$course->id,
        );

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Student', $content);
        $this->assertStringContainsString('Course Only Child', $content);
        $this->assertStringContainsString('Course Only Math', $content);
        $this->assertStringContainsString('Course Only Week', $content);
        $this->assertStringContainsString('present', $content);
    }

    public function test_teacher_cannot_export(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/exports?resource=users&format=csv')
            ->assertForbidden();
    }

    public function test_support_staff_cannot_export(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/exports?resource=users&format=csv')
            ->assertForbidden();

        $this->assertSame(0, AuditLog::query()->where('action', 'export.users')->count());
    }
}
