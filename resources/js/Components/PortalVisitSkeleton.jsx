function Bone({ className = '' }) {
    return <div className={`animate-pulse rounded-xl bg-slate-200/85 ${className}`} />;
}

function PageChrome({ titleWidth = 'w-56', actions = 2 }) {
    return (
        <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0 flex-1 space-y-3">
                <Bone className={`h-9 ${titleWidth} max-w-full`} />
                <div className="h-1 w-16 rounded-full bg-gradient-to-r from-sky-500/50 via-cyan-400/40 to-amber-400/40" />
                <Bone className="h-4 w-full max-w-xl rounded-lg bg-slate-200/70" />
            </div>
            {actions > 0 ? (
                <div className="flex flex-wrap gap-2">
                    {Array.from({ length: actions }).map((_, index) => (
                        <Bone key={index} className="h-10 w-28 rounded-xl" />
                    ))}
                </div>
            ) : null}
        </div>
    );
}

function PanelShell({ children }) {
    return (
        <section className="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-6">
            <div
                className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-sky-500/70 via-cyan-400/60 to-amber-400/50"
                aria-hidden="true"
            />
            {children}
        </section>
    );
}

function ListRows({ count = 5 }) {
    return (
        <ul className="space-y-3">
            {Array.from({ length: count }).map((_, index) => (
                <li
                    key={index}
                    className="flex items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/60 px-3 py-3"
                >
                    <Bone className="h-10 w-10 shrink-0 rounded-full" />
                    <div className="min-w-0 flex-1 space-y-2">
                        <Bone className="h-4 w-40 max-w-full rounded-lg" />
                        <Bone className="h-3 w-56 max-w-full rounded-lg bg-slate-200/65" />
                    </div>
                    <Bone className="h-7 w-16 shrink-0 rounded-full" />
                </li>
            ))}
        </ul>
    );
}

function DashboardSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-72" actions={3} />
            <div className="mb-8 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5 xl:gap-4">
                {Array.from({ length: 5 }).map((_, index) => (
                    <div
                        key={index}
                        className="relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 p-5"
                    >
                        <div className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-sky-500/60 via-cyan-400/50 to-amber-400/40" />
                        <Bone className="h-3 w-16 rounded-md bg-slate-200/70" />
                        <Bone className="mt-3 h-8 w-14" />
                    </div>
                ))}
            </div>
            <PanelShell>
                <div className="mb-5 flex items-start justify-between gap-3 border-b border-slate-100/90 pb-4">
                    <div className="space-y-2">
                        <Bone className="h-5 w-36" />
                        <Bone className="h-3 w-52 rounded-lg bg-slate-200/65" />
                    </div>
                    <Bone className="h-4 w-28 rounded-lg bg-slate-200/65" />
                </div>
                <ListRows count={3} />
            </PanelShell>
        </>
    );
}

function ListSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-64" actions={1} />
            <PanelShell>
                <div className="mb-5 flex flex-wrap items-center gap-2 border-b border-slate-100/90 pb-4">
                    <Bone className="h-10 w-full max-w-xs rounded-xl" />
                    <Bone className="h-10 w-28 rounded-xl" />
                    <Bone className="h-10 w-24 rounded-xl" />
                </div>
                <ListRows count={6} />
            </PanelShell>
        </>
    );
}

function HealthSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-48" actions={1} />
            <div className="mb-6 overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 sm:p-6">
                <div className="flex flex-wrap gap-2">
                    <Bone className="h-6 w-24 rounded-full bg-sky-200/80" />
                    <Bone className="h-6 w-28 rounded-full bg-slate-200/80" />
                </div>
                <Bone className="mt-4 h-8 w-72 max-w-full" />
                <Bone className="mt-3 h-4 w-full max-w-lg rounded-lg bg-slate-200/65" />
            </div>
            <div className="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
                {Array.from({ length: 4 }).map((_, index) => (
                    <div key={index} className="rounded-2xl border border-slate-200/80 bg-white/95 p-4">
                        <Bone className="h-4 w-28" />
                        <Bone className="mt-4 h-8 w-12" />
                        <Bone className="mt-2 h-3 w-40 max-w-full rounded-lg bg-slate-200/65" />
                    </div>
                ))}
            </div>
            <PanelShell>
                <div className="mb-4 space-y-2 border-b border-slate-100/90 pb-4">
                    <Bone className="h-5 w-40" />
                    <Bone className="h-3 w-72 max-w-full rounded-lg bg-slate-200/65" />
                </div>
                <div className="mb-2 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {Array.from({ length: 4 }).map((_, index) => (
                        <div key={index} className="rounded-2xl border border-sky-100/80 bg-sky-50/30 p-4">
                            <Bone className="h-4 w-32" />
                            <Bone className="mt-3 h-8 w-10" />
                            <Bone className="mt-2 h-3 w-28 rounded-lg bg-slate-200/65" />
                        </div>
                    ))}
                </div>
            </PanelShell>
            <div className="mt-6">
                <PanelShell>
                    <div className="mb-4 space-y-2 border-b border-slate-100/90 pb-4">
                        <Bone className="h-5 w-36" />
                        <Bone className="h-3 w-64 max-w-full rounded-lg bg-slate-200/65" />
                    </div>
                    <ul className="grid gap-3 lg:grid-cols-2">
                        {Array.from({ length: 4 }).map((_, index) => (
                            <li
                                key={index}
                                className="flex items-start gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3"
                            >
                                <div className="min-w-0 flex-1 space-y-2">
                                    <Bone className="h-4 w-48 max-w-full" />
                                    <Bone className="h-3 w-72 max-w-full rounded-lg bg-slate-200/65" />
                                </div>
                                <Bone className="h-6 w-16 shrink-0 rounded-full" />
                            </li>
                        ))}
                    </ul>
                </PanelShell>
            </div>
        </>
    );
}

function CalendarSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-52" actions={2} />
            <PanelShell>
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <Bone className="h-8 w-40" />
                    <div className="flex gap-2">
                        <Bone className="h-9 w-9 rounded-xl" />
                        <Bone className="h-9 w-9 rounded-xl" />
                    </div>
                </div>
                <div className="mb-2 grid grid-cols-7 gap-2">
                    {Array.from({ length: 7 }).map((_, index) => (
                        <Bone key={index} className="h-3 w-full rounded-md bg-slate-200/65" />
                    ))}
                </div>
                <div className="grid grid-cols-7 gap-2">
                    {Array.from({ length: 35 }).map((_, index) => (
                        <Bone key={index} className="aspect-square w-full rounded-lg bg-slate-100" />
                    ))}
                </div>
            </PanelShell>
        </>
    );
}

function SettingsSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-40" actions={1} />
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <PanelShell>
                    <div className="space-y-5">
                        {Array.from({ length: 5 }).map((_, index) => (
                            <div key={index} className="space-y-2">
                                <Bone className="h-3 w-24 rounded-md bg-slate-200/70" />
                                <Bone className="h-11 w-full rounded-xl" />
                            </div>
                        ))}
                    </div>
                </PanelShell>
                <PanelShell>
                    <Bone className="mb-4 h-5 w-28" />
                    <div className="space-y-3">
                        <Bone className="h-16 w-full rounded-xl" />
                        <Bone className="h-4 w-full rounded-lg bg-slate-200/65" />
                        <Bone className="h-4 w-48 max-w-full rounded-lg bg-slate-200/65" />
                    </div>
                </PanelShell>
            </div>
        </>
    );
}

function DetailSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-60" actions={2} />
            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <PanelShell>
                        <Bone className="mb-4 h-5 w-32" />
                        <div className="space-y-3">
                            <Bone className="h-4 w-full rounded-lg" />
                            <Bone className="h-4 w-full max-w-xl rounded-lg bg-slate-200/70" />
                            <Bone className="h-4 w-72 max-w-full rounded-lg bg-slate-200/65" />
                            <Bone className="h-32 w-full rounded-2xl bg-slate-100" />
                        </div>
                    </PanelShell>
                </div>
                <PanelShell>
                    <Bone className="mb-4 h-5 w-24" />
                    <div className="space-y-3">
                        {Array.from({ length: 4 }).map((_, index) => (
                            <div key={index} className="flex items-center justify-between gap-3">
                                <Bone className="h-3 w-20 rounded-md bg-slate-200/70" />
                                <Bone className="h-3 w-24 rounded-md" />
                            </div>
                        ))}
                    </div>
                </PanelShell>
            </div>
        </>
    );
}

function DefaultSkeleton() {
    return (
        <>
            <PageChrome titleWidth="w-52" actions={1} />
            <PanelShell>
                <div className="mb-5 space-y-2 border-b border-slate-100/90 pb-4">
                    <Bone className="h-5 w-40" />
                    <Bone className="h-3 w-56 max-w-full rounded-lg bg-slate-200/65" />
                </div>
                <div className="space-y-3">
                    <Bone className="h-4 w-full rounded-lg" />
                    <Bone className="h-4 w-full max-w-2xl rounded-lg bg-slate-200/70" />
                    <Bone className="h-4 w-64 max-w-full rounded-lg bg-slate-200/65" />
                    <Bone className="mt-4 h-40 w-full rounded-2xl bg-slate-100" />
                </div>
            </PanelShell>
        </>
    );
}

function normalizePath(target) {
    if (!target) {
        return '/';
    }

    try {
        if (typeof target === 'string' && target.startsWith('http')) {
            return new URL(target).pathname;
        }

        if (typeof target === 'object' && target.pathname) {
            return target.pathname;
        }

        const asString = String(target);
        return asString.startsWith('/') ? asString.split('?')[0] : `/${asString.split('?')[0]}`;
    } catch {
        return '/';
    }
}

export function resolveVisitSkeletonVariant(targetUrl) {
    const path = normalizePath(targetUrl);

    if (path === '/dashboard' || path === '/teacher/dashboard' || path === '/student/dashboard') {
        return 'dashboard';
    }

    if (path === '/admin/system-health') {
        return 'health';
    }

    if (
        path === '/admin/sessions' ||
        path === '/teacher/sessions' ||
        path === '/student/schedule' ||
        (path.startsWith('/admin/courses/') && path.endsWith('/sessions'))
    ) {
        return 'calendar';
    }

    if (
        path === '/admin/settings' ||
        path === '/admin/profile' ||
        path === '/admin/email-notifications' ||
        path === '/admin/registration-forms' ||
        path === '/admin/custom-fields' ||
        path === '/force-change-password' ||
        path.includes('/edit')
    ) {
        return 'settings';
    }

    if (
        /\/\d+(\/|$)/.test(path) ||
        path.startsWith('/progress/') ||
        path.startsWith('/assignments/') ||
        path.startsWith('/support/')
    ) {
        return 'detail';
    }

    if (
        path.startsWith('/admin/') ||
        path === '/progress' ||
        path === '/assignments' ||
        path === '/resources' ||
        path === '/notifications' ||
        path === '/support'
    ) {
        return 'list';
    }

    return 'default';
}

const variants = {
    dashboard: DashboardSkeleton,
    list: ListSkeleton,
    health: HealthSkeleton,
    calendar: CalendarSkeleton,
    settings: SettingsSkeleton,
    detail: DetailSkeleton,
    default: DefaultSkeleton,
};

export default function PortalVisitSkeleton({ targetUrl }) {
    const variant = resolveVisitSkeletonVariant(targetUrl);
    const Body = variants[variant] ?? DefaultSkeleton;

    return (
        <div
            data-visit-skeleton="true"
            data-visit-skeleton-variant={variant}
            className="pointer-events-none absolute inset-0 z-20 overflow-hidden rounded-[inherit] bg-[#f7fafc] p-4 sm:p-6 lg:p-8"
            aria-busy="true"
            aria-live="polite"
        >
            <span className="sr-only">Loading page</span>
            <Body />
        </div>
    );
}
