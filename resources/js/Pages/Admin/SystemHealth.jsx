import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Badge,
    EmptyState,
    ListRow,
    MetaChip,
    PageHeader,
    Panel,
    PanelHeader,
    secondaryButtonClass,
} from '../../Components/ui';

function formatWhen(value) {
    if (!value) {
        return '—';
    }

    try {
        return new Date(value).toLocaleString(undefined, {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    } catch {
        return value;
    }
}

function formatKb(bytes) {
    if (bytes == null) {
        return '—';
    }

    return `${Math.round(bytes / 1024)} KB`;
}

const CHECK_COPY = {
    vite_manifest: {
        title: 'Website files are ready',
        help: 'The public site has its built files on the server.',
    },
    app_entry_budget: {
        title: 'Website stays fast',
        help: 'The main website script is within the size limit.',
    },
    storage_writable: {
        title: 'Server can save files',
        help: 'Uploads and logs can be written normally.',
    },
    mail_from: {
        title: 'Emails can send',
        help: 'Outbound mail has a From address configured.',
    },
    app_debug: {
        title: 'Safe live settings',
        help: 'Debug mode is off when the site is in production.',
    },
    home_cms: {
        title: 'Homepage is published',
        help: 'Visitors can see the marketing homepage.',
    },
    home_teachers: {
        title: 'Teacher profiles are on the site',
        help: 'Published teachers appear on the public homepage.',
    },
    registration_catalog: {
        title: 'Registration subjects are ready',
        help: 'Applicants can pick subjects when they register.',
    },
    failed_jobs: {
        title: 'Background work is healthy',
        help: 'Emails and other queued tasks are not stuck failing.',
    },
};

const INFORMATIONAL_CHECK_IDS = new Set(['pending_teachers', 'pending_students']);

const SCHEDULE_LABELS = {
    'classes:send-reminders': 'Class reminders',
    'nmf:materialize-course-schedules': 'Fill upcoming class schedule',
    'meet:rotate-after-class': 'Rotate Meet links after class',
    'nmf:prune-rejected-applications': 'Clean up old rejected applications',
    'nmf:mark-missed-attendance': 'Auto-mark students missed (no portal Join Meet)',
};

function reviewBreakdown(ops) {
    const parts = [];
    const teachers = ops.pending_teacher_applications ?? 0;
    const students = ops.pending_student_applications ?? 0;
    const enrollments = ops.pending_enrollment_requests ?? 0;
    const tickets = ops.open_support_tickets ?? 0;

    if (teachers > 0) {
        parts.push(`${teachers} teacher application${teachers === 1 ? '' : 's'}`);
    }
    if (students > 0) {
        parts.push(`${students} student application${students === 1 ? '' : 's'}`);
    }
    if (enrollments > 0) {
        parts.push(`${enrollments} course join request${enrollments === 1 ? '' : 's'}`);
    }
    if (tickets > 0) {
        parts.push(`${tickets} support conversation${tickets === 1 ? '' : 's'}`);
    }

    return parts.join(' · ');
}

function OverviewTile({ label, value, hint }) {
    return (
        <section className="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_14px_32px_-24px_rgba(15,23,42,0.16)] transition hover:-translate-y-0.5 hover:border-sky-300/60 hover:shadow-[0_16px_36px_-20px_rgba(2,132,199,0.35)] motion-reduce:hover:translate-y-0">
            <div className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-sky-500 via-cyan-400 to-amber-400 opacity-90" />
            <div className="text-sm font-medium text-slate-500">{label}</div>
            <div className="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[1.65rem]">
                {value}
            </div>
            {hint ? <div className="mt-1 text-xs leading-relaxed text-slate-400">{hint}</div> : null}
        </section>
    );
}

function StatusBanner({ allClear, failing, waitingTotal, reviewSummary, generatedAt, passed, total }) {
    let tone;
    let badge;
    let title;
    let body;
    let bar;
    let showPulse = false;

    if (!allClear) {
        tone = 'border-rose-200/70 bg-white';
        badge = { variant: 'rose', label: 'Needs a fix' };
        title = 'Something needs fixing';
        body = `${failing} site check${failing === 1 ? '' : 's'} need${failing === 1 ? 's' : ''} attention. See Site readiness below.`;
        bar = 'from-rose-500 via-amber-400 to-orange-400';
    } else if (waitingTotal > 0) {
        tone = 'border-slate-200/80 bg-white';
        badge = { variant: 'emerald', label: 'Site is healthy' };
        title = 'Site is healthy';
        body = `${waitingTotal} item${waitingTotal === 1 ? '' : 's'} need your review${reviewSummary ? `: ${reviewSummary}` : ''}.`;
        bar = 'from-sky-500 via-cyan-400 to-amber-400';
        showPulse = true;
    } else {
        tone = 'border-slate-200/80 bg-white';
        badge = { variant: 'emerald', label: 'All good' };
        title = 'Everything looks good';
        body = 'Website and portal checks passed. Nothing needs your review right now.';
        bar = 'from-sky-500 via-cyan-400 to-amber-400';
        showPulse = true;
    }

    return (
        <section
            className={`relative overflow-hidden rounded-2xl border p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_18px_40px_-28px_rgba(15,23,42,0.18)] sm:p-6 ${tone}`}
        >
            <div className={`absolute inset-x-0 top-0 h-1 bg-gradient-to-r ${bar}`} aria-hidden="true" />
            <div className="relative min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                    <span
                        className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                            badge.variant === 'rose'
                                ? 'bg-rose-50 text-rose-900 ring-rose-200'
                                : 'bg-green-50 text-green-800 ring-green-200'
                        }`}
                    >
                        {showPulse ? (
                            <span className="relative flex h-1.5 w-1.5" aria-hidden="true">
                                <span className="absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-60 motion-safe:animate-ping" />
                                <span className="relative inline-flex h-1.5 w-1.5 rounded-full bg-green-500" />
                            </span>
                        ) : null}
                        {badge.label}
                    </span>
                    <Badge variant="slate">
                        {passed} / {total} checks OK
                    </Badge>
                    {allClear && waitingTotal > 0 ? <Badge variant="gold">{waitingTotal} to review</Badge> : null}
                </div>
                <h2 className="mt-3 font-display text-2xl font-semibold tracking-tight text-slate-900 sm:text-[1.7rem]">
                    {title}
                </h2>
                <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">{body}</p>
                <p className="mt-3 text-xs text-slate-500">Last checked {formatWhen(generatedAt)}</p>
            </div>
        </section>
    );
}

function DetailRow({ label, value, hint }) {
    return (
        <div className="flex flex-col gap-0.5 border-b border-slate-100/90 py-3 last:border-0 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
            <dt className="text-sm font-medium text-slate-500">{label}</dt>
            <dd className="min-w-0 text-sm font-semibold text-slate-900 sm:text-right">
                <span className="break-all">{value}</span>
                {hint ? <span className="mt-0.5 block text-xs font-normal text-slate-500">{hint}</span> : null}
            </dd>
        </div>
    );
}

function BudgetBar({ used, budget }) {
    if (!used || !budget) {
        return null;
    }

    const pct = Math.min(100, Math.round((used / budget) * 100));
    const healthy = used <= budget;

    return (
        <div className="mt-4">
            <div className="mb-1.5 flex items-center justify-between text-xs text-slate-500">
                <span>Website script size</span>
                <span className="tabular-nums">
                    {formatKb(used)} / {formatKb(budget)} ({pct}%)
                </span>
            </div>
            <div className="h-2.5 overflow-hidden rounded-full bg-slate-100 ring-1 ring-slate-200/70">
                <div
                    className={`h-full rounded-full transition-all ${
                        healthy
                            ? 'bg-gradient-to-r from-emerald-500 to-cyan-400'
                            : 'bg-gradient-to-r from-rose-500 to-amber-400'
                    }`}
                    style={{ width: `${pct}%` }}
                />
            </div>
        </div>
    );
}

export default function SystemHealth({ report }) {
    const [refreshing, setRefreshing] = useState(false);
    const features = report?.features ?? {};
    const runtime = report?.runtime ?? {};
    const ops = report?.ops ?? {};
    const frontend = report?.frontend ?? {};
    const checklist = report?.checklist ?? [];

    const readinessChecks = checklist.filter((item) => !INFORMATIONAL_CHECK_IDS.has(item.id));
    const failing = readinessChecks.filter((item) => !item.ok).length;
    const passed = readinessChecks.length - failing;
    const allClear = failing === 0;
    const failedJobs = runtime.failed_jobs ?? 0;
    const waitingTotal =
        (ops.pending_teacher_applications ?? 0) +
        (ops.pending_student_applications ?? 0) +
        (ops.pending_enrollment_requests ?? 0) +
        (ops.open_support_tickets ?? 0);
    const reviewSummary = reviewBreakdown(ops);

    const refresh = () => {
        setRefreshing(true);
        router.reload({
            only: ['report'],
            preserveScroll: true,
            onFinish: () => setRefreshing(false),
        });
    };

    const reviewCards = [
        {
            label: 'People applying to teach',
            value: ops.pending_teacher_applications ?? 0,
            href: '/admin/teacher-applications',
            hint: 'Open teacher applications',
        },
        {
            label: 'Students waiting for approval',
            value: ops.pending_student_applications ?? 0,
            href: '/admin/student-applications',
            hint: 'Open student applications',
        },
        {
            label: 'Course join requests',
            value: ops.pending_enrollment_requests ?? 0,
            href: '/admin/enrollment-requests',
            hint: 'Open enrollment requests',
        },
        {
            label: 'Open support conversations',
            value: ops.open_support_tickets ?? 0,
            href: '/support',
            hint: 'Open support',
        },
    ];

    const orderedChecks = [
        ...readinessChecks.filter((item) => !item.ok),
        ...readinessChecks.filter((item) => item.ok),
    ];

    return (
        <AppLayout title="System health">
            <PageHeader
                title="System health"
                description="A simple check that the website and portal are ready. Technical details are at the bottom."
                actions={
                    <button type="button" className={secondaryButtonClass} onClick={refresh} disabled={refreshing}>
                        {refreshing ? 'Refreshing…' : 'Refresh'}
                    </button>
                }
            />

            <div className="space-y-6">
                <StatusBanner
                    allClear={allClear}
                    failing={failing}
                    waitingTotal={waitingTotal}
                    reviewSummary={reviewSummary}
                    generatedAt={report?.generated_at}
                    passed={passed}
                    total={readinessChecks.length}
                />

                <div className="grid grid-cols-2 gap-3 xl:grid-cols-4 xl:gap-4">
                    <OverviewTile
                        label="Website"
                        value={features.public_site ? 'Live' : 'Off'}
                        hint={features.public_site ? 'Visitors can browse the public site' : 'Public site is gated off'}
                    />
                    <OverviewTile
                        label="Site checks"
                        value={allClear ? 'All good' : `${failing} to fix`}
                        hint={allClear ? 'Readiness checks passed' : 'See Site readiness below'}
                    />
                    <OverviewTile
                        label="Needs review"
                        value={waitingTotal === 0 ? 'None' : waitingTotal}
                        hint={waitingTotal === 0 ? 'Nothing waiting for you' : reviewSummary || 'Applications or support'}
                    />
                    <OverviewTile
                        label="Failed jobs"
                        value={failedJobs === 0 ? 'None' : failedJobs}
                        hint={failedJobs === 0 ? 'Queue is clear' : 'Background tasks need attention'}
                    />
                </div>

                <Panel>
                    <PanelHeader
                        title="Needs your review"
                        description="Work waiting on your team. This is normal day-to-day activity — it does not mean the site is broken."
                    />
                    {waitingTotal === 0 ? (
                        <EmptyState
                            title="Nothing waiting for review"
                            description="No teacher or student applications, course join requests, or open support conversations right now."
                        />
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {reviewCards.map((card) => {
                                const hasWork = card.value > 0;

                                return (
                                    <Link
                                        key={card.label}
                                        href={card.href}
                                        className={`group relative overflow-hidden rounded-2xl border p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:-translate-y-0.5 hover:border-sky-300/70 hover:shadow-[0_16px_36px_-20px_rgba(2,132,199,0.35)] motion-reduce:hover:translate-y-0 ${
                                            hasWork
                                                ? 'border-sky-200/80 bg-sky-50/50'
                                                : 'border-slate-200/80 bg-white'
                                        }`}
                                    >
                                        {hasWork ? (
                                            <span
                                                className="absolute inset-y-3 left-0 w-1 rounded-full bg-gradient-to-b from-sky-500 to-cyan-400"
                                                aria-hidden="true"
                                            />
                                        ) : null}
                                        <div className={hasWork ? 'pl-3' : ''}>
                                            <div className="text-sm font-medium text-slate-600">{card.label}</div>
                                            <div
                                                className={`mt-2 font-display text-3xl font-semibold tabular-nums ${
                                                    hasWork ? 'text-amber-950' : 'text-slate-900'
                                                }`}
                                            >
                                                {card.value}
                                            </div>
                                            <div className="mt-1 text-xs font-semibold text-sky-700 group-hover:underline">
                                                {card.hint} →
                                            </div>
                                        </div>
                                    </Link>
                                );
                            })}
                        </div>
                    )}
                </Panel>

                <Panel>
                    <PanelHeader
                        title="Site readiness"
                        description="Good means ready. Needs fix means fix before a client demo."
                        count={readinessChecks.length}
                    />
                    {orderedChecks.length === 0 ? (
                        <EmptyState title="No checks yet" description="Refresh the page to load the latest status." />
                    ) : (
                        <ul className="grid gap-3 lg:grid-cols-2">
                            {orderedChecks.map((item) => {
                                const copy = CHECK_COPY[item.id] ?? {
                                    title: item.label,
                                    help: item.detail,
                                };
                                const ok = item.ok;

                                return (
                                    <ListRow
                                        key={item.id}
                                        accent={ok ? 'emerald' : 'rose'}
                                        highlighted={false}
                                        className={ok ? '' : 'border-rose-200/80 bg-rose-50/40'}
                                        title={
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-semibold text-slate-900">{copy.title}</span>
                                                <span
                                                    className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${
                                                        ok
                                                            ? 'bg-green-50 text-green-800 ring-green-200'
                                                            : 'bg-rose-50 text-rose-900 ring-rose-200'
                                                    }`}
                                                >
                                                    {ok ? 'Good' : 'Needs fix'}
                                                </span>
                                            </div>
                                        }
                                        meta={<span className="text-sm text-slate-600">{copy.help}</span>}
                                        badges={
                                            item.detail && item.detail !== copy.help ? (
                                                <MetaChip
                                                    label="Detail"
                                                    value={item.detail}
                                                    tone={ok ? 'default' : 'danger'}
                                                />
                                            ) : null
                                        }
                                        actions={
                                            item.href ? (
                                                <Link
                                                    href={item.href}
                                                    className="text-sm font-semibold text-sky-700 hover:text-sky-800 hover:underline"
                                                >
                                                    Open related page →
                                                </Link>
                                            ) : null
                                        }
                                    />
                                );
                            })}
                        </ul>
                    )}
                </Panel>

                <Panel>
                    <PanelHeader
                        title="Technical details"
                        description="For IT / developers — safe to ignore during normal checks. No passwords or keys are shown."
                        action={
                            <a href="/up" target="_blank" rel="noreferrer" className={secondaryButtonClass}>
                                Open server status page
                            </a>
                        }
                    />

                    <div className="grid gap-4 xl:grid-cols-2">
                        <div className="rounded-2xl border border-sky-100/90 bg-sky-50/40 p-4 sm:p-5">
                            <h3 className="text-sm font-semibold text-sky-950">Website build</h3>
                            <dl className="mt-2">
                                <DetailRow label="Build files" value={frontend.manifest_ok ? 'Present' : 'Missing'} />
                                <DetailRow label="Main script" value={frontend.entry_file || '—'} />
                                <DetailRow
                                    label="Compressed size"
                                    value={formatKb(frontend.entry_gzip_bytes)}
                                    hint={`Budget ${formatKb(frontend.budget_gzip_bytes)}`}
                                />
                            </dl>
                            <BudgetBar used={frontend.entry_gzip_bytes} budget={frontend.budget_gzip_bytes} />
                        </div>

                        <div className="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 sm:p-5">
                            <h3 className="text-sm font-semibold text-slate-800">Automatic jobs</h3>
                            <ul className="mt-3 space-y-2">
                                {(runtime.scheduled_commands || []).map((command) => (
                                    <li
                                        key={command}
                                        className="flex items-start justify-between gap-3 rounded-xl border border-slate-200/70 bg-white/80 px-3 py-2.5"
                                    >
                                        <div>
                                            <p className="text-sm font-semibold text-slate-800">
                                                {SCHEDULE_LABELS[command] || command}
                                            </p>
                                            <p className="mt-0.5 font-mono text-[11px] text-slate-500">{command}</p>
                                        </div>
                                        <span className="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset bg-green-50 text-green-800 ring-green-200">
                                            Scheduled
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </Panel>
            </div>
        </AppLayout>
    );
}
