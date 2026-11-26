<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\CmsPage;
use App\Models\EnrollmentRequest;
use App\Models\HomeTeacher;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\FeaturePhase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemHealthReport
{
    private const APP_ENTRY_GZIP_BUDGET = 180_000;

    /**
     * Read-only QA / ops snapshot for Super Admins. Never includes secrets.
     *
     * @return array{
     *     generated_at: string,
     *     environment: array<string, mixed>,
     *     features: array<string, mixed>,
     *     runtime: array<string, mixed>,
     *     frontend: array<string, mixed>,
     *     checklist: list<array{id: string, label: string, ok: bool, detail: string, href: string|null}>
     * }
     */
    public function toArray(): array
    {
        $pendingTeachers = User::query()
            ->where('role', Role::Teacher)
            ->where('registration_status', RegistrationStatus::Pending)
            ->count();

        $pendingStudents = User::query()
            ->where('role', Role::Student)
            ->where('registration_status', RegistrationStatus::Pending)
            ->count();

        $pendingEnrollments = Schema::hasTable('enrollment_requests')
            ? EnrollmentRequest::query()->whereIn('status', ['new', 'in_progress'])->count()
            : 0;

        $openTickets = Schema::hasTable('support_tickets')
            ? SupportTicket::query()->whereIn('status', ['open', 'in_progress'])->count()
            : 0;

        $homePublished = CmsPage::query()
            ->where('slug', 'home')
            ->where('is_published', true)
            ->exists();

        $publishedTeachers = HomeTeacher::query()->published()->count();

        $catalogSubjectCount = $this->catalogSubjectCount();
        $frontend = $this->frontendBuild();
        $queue = $this->queueStatus();
        $storageWritable = is_writable(storage_path()) && is_writable(storage_path('logs'));
        $mailConfigured = filled(config('mail.from.address'));
        $appDebug = (bool) config('app.debug');
        $appEnv = (string) config('app.env');
        $productionLike = in_array($appEnv, ['production', 'prod'], true);

        $checklist = [
            $this->check(
                'vite_manifest',
                'Frontend Vite manifest present',
                (bool) $frontend['manifest_ok'],
                $frontend['manifest_ok']
                    ? 'public/build/manifest.json found'
                    : 'Run npm run build on the server',
                null,
            ),
            $this->check(
                'app_entry_budget',
                'App JS entry within gzip budget',
                (bool) $frontend['within_budget'],
                $frontend['detail'],
                null,
            ),
            $this->check(
                'storage_writable',
                'Storage directories writable',
                $storageWritable,
                $storageWritable ? 'storage/ and storage/logs are writable' : 'Fix ownership for www-data',
                null,
            ),
            $this->check(
                'mail_from',
                'Mail from address configured',
                $mailConfigured,
                $mailConfigured ? (string) config('mail.from.address') : 'Set MAIL_FROM_ADDRESS',
                null,
            ),
            $this->check(
                'app_debug',
                'APP_DEBUG off in production',
                ! $productionLike || ! $appDebug,
                $productionLike
                    ? ($appDebug ? 'APP_DEBUG is true on production' : 'APP_DEBUG is false')
                    : "Non-production env ({$appEnv})",
                null,
            ),
            $this->check(
                'home_cms',
                'Home CMS page published',
                $homePublished,
                $homePublished ? 'slug=home is published' : 'Publish the home CMS page',
                FeaturePhase::publicSiteAvailable() ? '/admin/cms/pages' : null,
            ),
            $this->check(
                'home_teachers',
                'Published home teachers',
                $publishedTeachers > 0 || ! FeaturePhase::publicSiteAvailable(),
                FeaturePhase::publicSiteAvailable()
                    ? ($publishedTeachers > 0 ? "{$publishedTeachers} published" : 'Seed or publish home teachers')
                    : 'Public site off — skipped',
                FeaturePhase::publicSiteAvailable() ? '/admin/cms/teachers' : null,
            ),
            $this->check(
                'registration_catalog',
                'Registration subjects available',
                $catalogSubjectCount > 0 || ! FeaturePhase::atLeast(3),
                FeaturePhase::atLeast(3)
                    ? ($catalogSubjectCount > 0 ? "{$catalogSubjectCount} subjects" : 'Seed registration catalogs')
                    : 'Phase < 3 — skipped',
                FeaturePhase::atLeast(3) ? '/admin/registration-catalogs' : null,
            ),
            $this->check(
                'pending_teachers',
                'Pending teacher applications (info)',
                true,
                "{$pendingTeachers} waiting for review",
                FeaturePhase::atLeast(3) ? '/admin/teacher-applications' : null,
            ),
            $this->check(
                'pending_students',
                'Pending student applications (info)',
                true,
                "{$pendingStudents} waiting for review",
                FeaturePhase::atLeast(3) ? '/admin/student-applications' : null,
            ),
            $this->check(
                'failed_jobs',
                'No failed queue jobs',
                ($queue['failed_jobs'] ?? 0) === 0,
                'Failed jobs: '.($queue['failed_jobs'] ?? 0),
                null,
            ),
        ];

        return [
            'generated_at' => now()->toIso8601String(),
            'environment' => [
                'app_name' => (string) config('app.name'),
                'app_url' => (string) config('app.url'),
                'app_env' => $appEnv,
                'app_debug' => $appDebug,
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'git_sha' => $this->gitShortSha(),
                'timezone' => (string) config('app.timezone'),
            ],
            'features' => FeaturePhase::payload(),
            'runtime' => [
                'queue_connection' => (string) config('queue.default'),
                'pending_jobs' => $queue['pending_jobs'],
                'failed_jobs' => $queue['failed_jobs'],
                'mail_mailer' => (string) config('mail.default'),
                'mail_from_set' => $mailConfigured,
                'storage_writable' => $storageWritable,
                'scheduled_commands' => [
                    'classes:send-reminders',
                    'nmf:materialize-course-schedules',
                    'meet:rotate-after-class',
                    'nmf:prune-rejected-applications',
                    'nmf:mark-missed-attendance',
                ],
                'health_endpoint' => '/up',
            ],
            'ops' => [
                'pending_teacher_applications' => $pendingTeachers,
                'pending_student_applications' => $pendingStudents,
                'pending_enrollment_requests' => $pendingEnrollments,
                'open_support_tickets' => $openTickets,
                'published_home_teachers' => $publishedTeachers,
                'catalog_subjects' => $catalogSubjectCount,
            ],
            'frontend' => $frontend,
            'checklist' => $checklist,
        ];
    }

    /**
     * @return array{id: string, label: string, ok: bool, detail: string, href: string|null}
     */
    private function check(string $id, string $label, bool $ok, string $detail, ?string $href): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'ok' => $ok,
            'detail' => $detail,
            'href' => $href,
        ];
    }

    private function catalogSubjectCount(): int
    {
        try {
            $payload = app(RegistrationCatalogService::class)->publicPayload();
            $subjects = $payload['subjects'] ?? [];

            return is_array($subjects) ? count($subjects) : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return array{
     *     manifest_ok: bool,
     *     entry_file: string|null,
     *     entry_bytes: int|null,
     *     entry_gzip_bytes: int|null,
     *     budget_gzip_bytes: int,
     *     within_budget: bool,
     *     detail: string
     * }
     */
    private function frontendBuild(): array
    {
        $budget = self::APP_ENTRY_GZIP_BUDGET;
        $manifestPath = public_path('build/manifest.json');

        if (! is_file($manifestPath)) {
            return [
                'manifest_ok' => false,
                'entry_file' => null,
                'entry_bytes' => null,
                'entry_gzip_bytes' => null,
                'budget_gzip_bytes' => $budget,
                'within_budget' => false,
                'detail' => 'manifest.json missing',
            ];
        }

        try {
            /** @var array<string, mixed> $manifest */
            $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return [
                'manifest_ok' => false,
                'entry_file' => null,
                'entry_bytes' => null,
                'entry_gzip_bytes' => null,
                'budget_gzip_bytes' => $budget,
                'within_budget' => false,
                'detail' => 'manifest.json unreadable',
            ];
        }

        $entry = $manifest['resources/js/app.jsx']['file'] ?? null;
        if (! is_string($entry) || $entry === '') {
            return [
                'manifest_ok' => true,
                'entry_file' => null,
                'entry_bytes' => null,
                'entry_gzip_bytes' => null,
                'budget_gzip_bytes' => $budget,
                'within_budget' => false,
                'detail' => 'app.jsx entry missing from manifest',
            ];
        }

        $path = public_path('build/'.$entry);
        if (! is_file($path)) {
            return [
                'manifest_ok' => true,
                'entry_file' => $entry,
                'entry_bytes' => null,
                'entry_gzip_bytes' => null,
                'budget_gzip_bytes' => $budget,
                'within_budget' => false,
                'detail' => "entry file missing: {$entry}",
            ];
        }

        $bytes = filesize($path);
        $bytes = $bytes === false ? 0 : $bytes;
        $gzip = strlen(gzencode((string) file_get_contents($path), 9));
        $ok = $gzip <= $budget;

        return [
            'manifest_ok' => true,
            'entry_file' => $entry,
            'entry_bytes' => $bytes,
            'entry_gzip_bytes' => $gzip,
            'budget_gzip_bytes' => $budget,
            'within_budget' => $ok,
            'detail' => sprintf(
                '%s — gzip %s / budget %s',
                $entry,
                $this->formatBytes($gzip),
                $this->formatBytes($budget),
            ),
        ];
    }

    /**
     * @return array{pending_jobs: int|null, failed_jobs: int}
     */
    private function queueStatus(): array
    {
        $failed = 0;
        $pending = null;

        try {
            if (Schema::hasTable('failed_jobs')) {
                $failed = (int) DB::table('failed_jobs')->count();
            }
            if (Schema::hasTable('jobs')) {
                $pending = (int) DB::table('jobs')->count();
            }
        } catch (Throwable) {
            // Queue tables may be unavailable on some drivers; keep the page readable.
        }

        return [
            'pending_jobs' => $pending,
            'failed_jobs' => $failed,
        ];
    }

    private function gitShortSha(): ?string
    {
        $gitDir = base_path('.git');
        if (! is_dir($gitDir)) {
            return null;
        }

        $headPath = $gitDir.'/HEAD';
        if (! is_readable($headPath)) {
            return null;
        }

        $head = trim((string) file_get_contents($headPath));
        if (str_starts_with($head, 'ref:')) {
            $ref = trim(substr($head, 4));
            $refPath = $gitDir.'/'.$ref;
            if (! is_readable($refPath)) {
                return null;
            }
            $sha = trim((string) file_get_contents($refPath));
        } else {
            $sha = $head;
        }

        return strlen($sha) >= 7 ? substr($sha, 0, 7) : $sha;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        return round($bytes / 1024, 1).' KB';
    }
}
