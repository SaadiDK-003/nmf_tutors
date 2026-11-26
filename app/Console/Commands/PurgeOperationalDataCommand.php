<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeOperationalDataCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nmf:purge-operational-data
                            {--force : Skip confirmation}';

    /**
     * @var string
     */
    protected $description = 'Remove courses, classes, alerts, support chat, and related operational data. Keeps all user accounts and CMS/public content.';

    /**
     * Tables wiped in FK-safe order (children first).
     *
     * @var list<string>
     */
    private const TABLES = [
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
        'contact_submissions',
        'audit_logs',
    ];

    public function handle(): int
    {
        $this->warn('This deletes courses, scheduled classes, assignments, portal alerts, support tickets, and similar operational rows.');
        $this->line('All user accounts, registration profiles, CMS/homepage content, and catalogs are kept.');

        if (! $this->option('force') && ! $this->confirm('Purge operational data now?', false)) {
            $this->warn('Cancelled.');

            return self::SUCCESS;
        }

        $before = $this->snapshot();

        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $count = DB::table($table)->count();
                DB::table($table)->delete();
                $this->line("Cleared {$table} ({$count})");
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $after = $this->snapshot();

        $this->newLine();
        $this->table(
            ['Metric', 'Before', 'After'],
            [
                ['Users (kept)', (string) $before['users'], (string) $after['users']],
                ['Courses', (string) $before['courses'], (string) $after['courses']],
                ['Classes', (string) $before['classes'], (string) $after['classes']],
                ['Alerts', (string) $before['alerts'], (string) $after['alerts']],
                ['Support tickets', (string) $before['tickets'], (string) $after['tickets']],
            ],
        );

        $this->info('Operational data purged. Accounts and CMS content remain.');

        return self::SUCCESS;
    }

    /**
     * @return array{users: int, courses: int, classes: int, alerts: int, tickets: int}
     */
    protected function snapshot(): array
    {
        return [
            'users' => User::query()->count(),
            'courses' => Schema::hasTable('courses') ? (int) DB::table('courses')->count() : 0,
            'classes' => Schema::hasTable('class_sessions') ? (int) DB::table('class_sessions')->count() : 0,
            'alerts' => Schema::hasTable('notifications') ? (int) DB::table('notifications')->count() : 0,
            'tickets' => Schema::hasTable('support_tickets') ? (int) DB::table('support_tickets')->count() : 0,
        ];
    }
}
