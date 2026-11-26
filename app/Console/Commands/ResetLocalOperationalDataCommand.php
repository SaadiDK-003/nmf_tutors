<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetLocalOperationalDataCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nmf:reset-local-data
                            {--force : Skip confirmation}
                            {--with-demo-users : Recreate empty @nmf.test demo accounts (no courses/classes)}';

    /**
     * @var string
     */
    protected $description = 'Wipe local teachers/students/courses/classes/alerts so QA can start fresh (blocked in production).';

    public function handle(): int
    {
        if (app()->environment('production', 'prod')) {
            $this->error('Refusing to run in production.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Delete local teachers, students, courses, classes, and alerts?', true)) {
            $this->warn('Cancelled.');

            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();

        try {
            $this->wipeTables([
                'assignment_submissions',
                'assignments',
                'session_attendances',
                'session_recordings',
                'class_sessions',
                'course_student',
                'courses',
                'enrollment_requests',
                'support_ticket_messages',
                'support_tickets',
                'learning_resources',
                'notifications',
                'student_registration_preferences',
                'custom_field_values',
                'audit_logs',
                'contact_submissions',
            ]);

            $deletedUsers = User::query()
                ->whereIn('role', [Role::Teacher, Role::Student])
                ->delete();

            $this->info("Deleted {$deletedUsers} teacher/student user(s).");
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if ($this->option('with-demo-users') || config('nmf.test_mode')) {
            $this->seedEmptyDemoUsers();
            $this->info('Recreated empty @nmf.test demo accounts (no courses/classes).');
        }

        $this->table(
            ['Metric', 'Count'],
            [
                ['Admins kept', (string) User::query()->where('role', Role::Admin)->count()],
                ['Teachers', (string) User::query()->where('role', Role::Teacher)->count()],
                ['Students', (string) User::query()->where('role', Role::Student)->count()],
                ['Courses', (string) DB::table('courses')->count()],
                ['Classes', (string) DB::table('class_sessions')->count()],
                ['Alerts', (string) DB::table('notifications')->count()],
            ],
        );

        $this->info('Local operational data cleared. CMS, catalogs, homepage teachers, and admins were kept.');

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $tables
     */
    protected function wipeTables(array $tables): void
    {
        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            DB::table($table)->delete();
            $this->line("Cleared {$table}");
        }
    }

    protected function seedEmptyDemoUsers(): void
    {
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

        User::query()->updateOrCreate(
            ['email' => 'teacher@nmf.test'],
            [
                'name' => 'Amina Teacher',
                'password' => 'password',
                'role' => Role::Teacher,
                'subjects' => null,
                'qualifications' => null,
                'experience' => null,
                'availability' => null,
                'registration_status' => null,
                'is_active' => true,
                'deactivated_at' => null,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'student@nmf.test'],
            [
                'name' => 'Omar Student',
                'password' => 'password',
                'role' => Role::Student,
                'is_active' => true,
                'deactivated_at' => null,
                'registration_status' => null,
            ],
        );
    }
}
