<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CourseWeeklySchedule;
use App\Models\DeviceToken;
use App\Models\LearningResource;
use App\Models\MakeupRequest;
use App\Models\SessionAttendance;
use App\Models\StudentRegistrationPreference;
use App\Models\User;
use App\Support\PrivateFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class UserPurgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_teacher_cascades_owned_content_and_private_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create([
            'email' => 'purge.teacher@example.com',
            'cv_path' => 'teachers/cvs/purge-teacher.pdf',
            'profile_photo_path' => 'teachers/photos/purge-teacher.jpg',
        ]);
        $otherTeacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();

        Storage::disk('local')->put('teachers/cvs/purge-teacher.pdf', 'cv');
        Storage::disk('local')->put('teachers/photos/purge-teacher.jpg', 'photo');

        $course = Course::query()->create([
            'title' => 'Teacher Cascade Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$student->id, $otherStudent->id]);

        $otherCourse = Course::query()->create([
            'title' => 'Other Teacher Course',
            'teacher_id' => $otherTeacher->id,
        ]);
        $otherCourse->students()->attach($otherStudent->id);

        CourseWeeklySchedule::query()->create([
            'course_id' => $course->id,
            'days_of_week' => ['mon'],
            'time_slots' => [
                ['day' => 'mon', 'start' => '10:00', 'end' => '11:00'],
            ],
            'start_time' => '10:00',
            'end_time' => '11:00',
            'effective_from' => now()->toDateString(),
            'is_active' => true,
        ]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Cascade Session',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'scheduled',
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
        ]);

        MakeupRequest::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => MakeupRequest::STATUS_PENDING,
        ]);

        Storage::disk('local')->put('assignments/teacher-attach.pdf', 'attachment');
        Storage::disk('local')->put('assignment-submissions/student-work.pdf', 'submission');
        Storage::disk('local')->put('resources/teacher-notes.pdf', 'resource');

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'title' => 'Cascade homework',
            'attachment_path' => 'assignments/teacher-attach.pdf',
            'original_filename' => 'teacher-attach.pdf',
            'status' => 'published',
        ]);

        AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => 'assignment-submissions/student-work.pdf',
            'original_filename' => 'student-work.pdf',
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        $resource = LearningResource::factory()->create([
            'uploaded_by' => $teacher->id,
            'course_id' => $course->id,
            'title' => 'Teacher notes',
            'file_path' => 'resources/teacher-notes.pdf',
            'original_filename' => 'teacher-notes.pdf',
            'visibility' => 'course',
            'is_published' => true,
        ]);

        DeviceToken::factory()->create([
            'user_id' => $teacher->id,
            'token' => 'ExponentPushToken[purge-teacher]',
        ]);

        $teacher->createToken('mobile');
        $this->insertSessionRow((int) $teacher->id);
        $this->insertNotificationRow((int) $teacher->id);

        $this->actingAs($admin)
            ->delete('/admin/users/'.$teacher->id)
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $teacher->id]);
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('courses', ['id' => $otherCourse->id]);
        $this->assertDatabaseMissing('course_weekly_schedules', ['course_id' => $course->id]);
        $this->assertDatabaseMissing('class_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('session_attendances', ['class_session_id' => $session->id]);
        $this->assertDatabaseMissing('makeup_requests', ['class_session_id' => $session->id]);
        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id]);
        $this->assertDatabaseMissing('assignment_submissions', ['assignment_id' => $assignment->id]);
        $this->assertDatabaseMissing('learning_resources', ['id' => $resource->id]);
        $this->assertDatabaseMissing('device_tokens', ['user_id' => $teacher->id]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $teacher->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $teacher->id,
        ]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $teacher->id]);
        $this->assertDatabaseMissing('course_student', ['course_id' => $course->id]);

        $this->assertFalse(PrivateFileStorage::exists('teachers/cvs/purge-teacher.pdf'));
        $this->assertFalse(PrivateFileStorage::exists('teachers/photos/purge-teacher.jpg'));
        $this->assertFalse(PrivateFileStorage::exists('assignments/teacher-attach.pdf'));
        $this->assertFalse(PrivateFileStorage::exists('assignment-submissions/student-work.pdf'));
        $this->assertFalse(PrivateFileStorage::exists('resources/teacher-notes.pdf'));

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Reused Teacher',
                'email' => 'purge.teacher@example.com',
                'password' => 'password',
                'role' => Role::Teacher->value,
            ])
            ->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', [
            'email' => 'purge.teacher@example.com',
            'name' => 'Reused Teacher',
        ]);
    }

    public function test_deleting_student_removes_owned_rows_files_and_scrubs_assignment_targets(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create([
            'email' => 'purge.student@example.com',
            'cv_path' => null,
            'profile_photo_path' => null,
        ]);
        $otherStudent = User::factory()->student()->create();

        $course = Course::query()->create([
            'title' => 'Student Cascade Course',
            'teacher_id' => $teacher->id,
        ]);
        $course->students()->attach([$student->id, $otherStudent->id]);

        $session = ClassSession::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'title' => 'Shared Session',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'scheduled',
        ]);

        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'absent',
        ]);
        SessionAttendance::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $otherStudent->id,
            'status' => 'present',
        ]);

        MakeupRequest::query()->create([
            'class_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => MakeupRequest::STATUS_PENDING,
        ]);

        StudentRegistrationPreference::query()->create([
            'user_id' => $student->id,
            'programme_id' => null,
            'level_id' => null,
            'subject_ids' => null,
        ]);

        Storage::disk('local')->put('assignment-submissions/purge-student.pdf', 'mine');
        Storage::disk('local')->put('assignment-submissions/other-student.pdf', 'theirs');
        Storage::disk('local')->put('assignments/keep-attach.pdf', 'keep');

        $assignment = Assignment::factory()->create([
            'teacher_id' => $teacher->id,
            'course_id' => $course->id,
            'student_ids' => [$student->id, $otherStudent->id],
            'title' => 'Targeted homework',
            'attachment_path' => 'assignments/keep-attach.pdf',
            'original_filename' => 'keep-attach.pdf',
            'status' => 'published',
        ]);

        $studentSubmission = AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => 'assignment-submissions/purge-student.pdf',
            'original_filename' => 'purge-student.pdf',
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        $otherSubmission = AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $otherStudent->id,
            'file_path' => 'assignment-submissions/other-student.pdf',
            'original_filename' => 'other-student.pdf',
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        DeviceToken::factory()->create([
            'user_id' => $student->id,
            'token' => 'ExponentPushToken[purge-student]',
        ]);
        $student->createToken('mobile');
        $this->insertSessionRow((int) $student->id);
        $this->insertNotificationRow((int) $student->id);

        $this->actingAs($admin)
            ->delete('/admin/users/'.$student->id)
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseHas('users', ['id' => $teacher->id]);
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('class_sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('assignments', ['id' => $assignment->id]);
        $this->assertDatabaseMissing('course_student', [
            'course_id' => $course->id,
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseHas('course_student', [
            'course_id' => $course->id,
            'student_id' => $otherStudent->id,
        ]);
        $this->assertDatabaseMissing('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseHas('session_attendances', [
            'class_session_id' => $session->id,
            'student_id' => $otherStudent->id,
        ]);
        $this->assertDatabaseMissing('makeup_requests', [
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseMissing('student_registration_preferences', [
            'user_id' => $student->id,
        ]);
        $this->assertDatabaseMissing('assignment_submissions', ['id' => $studentSubmission->id]);
        $this->assertDatabaseHas('assignment_submissions', ['id' => $otherSubmission->id]);
        $this->assertDatabaseMissing('device_tokens', ['user_id' => $student->id]);
        $this->assertSame(0, PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $student->id)
            ->count());
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $student->id,
        ]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $student->id]);

        $assignment->refresh();
        $this->assertSame([(int) $otherStudent->id], $assignment->targetedStudentIds());

        $this->assertFalse(PrivateFileStorage::exists('assignment-submissions/purge-student.pdf'));
        $this->assertTrue(PrivateFileStorage::exists('assignment-submissions/other-student.pdf'));
        $this->assertTrue(PrivateFileStorage::exists('assignments/keep-attach.pdf'));
    }

    protected function insertSessionRow(int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);
    }

    protected function insertNotificationRow(int $userId): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'Tests\\FakeNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $userId,
            'data' => json_encode(['title' => 'purge-test'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
