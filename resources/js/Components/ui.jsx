export function Panel({ children, className = '' }) {
    return (
        <section
            className={`portal-panel @container relative min-w-0 overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_18px_40px_-28px_rgba(15,23,42,0.18)] backdrop-blur-sm sm:p-6 ${className}`}
        >
            <div
                className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-sky-500/80 via-cyan-400/70 to-amber-400/60"
                aria-hidden="true"
            />
            {children}
        </section>
    );
}

export function PanelHeader({ title, description, action, count }) {
    return (
        <div className="mb-5 flex flex-wrap items-start justify-between gap-3 border-b border-slate-100/90 pb-4">
            <div className="min-w-0">
                <h2 className="font-display text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">{title}</h2>
                {description && <p className="mt-1 text-sm leading-relaxed text-slate-500">{description}</p>}
            </div>
            <div className="flex items-center gap-2">
                {typeof count === 'number' && (
                    <span className="rounded-full bg-slate-100/90 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200/70">
                        {count}
                    </span>
                )}
                {action}
            </div>
        </div>
    );
}

export function PageHeader({ title, description, actions }) {
    return (
        <div
            className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
            data-tour="page-header"
        >
            <div className="min-w-0">
                <h1 className="font-display text-3xl font-semibold tracking-tight text-slate-900 sm:text-[2.15rem] sm:leading-tight">
                    {title}
                </h1>
                <div
                    className="mt-3 h-1 w-16 rounded-full bg-gradient-to-r from-sky-500 via-cyan-400 to-amber-400"
                    aria-hidden="true"
                />
                {description && (
                    <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-500 sm:text-[15px]">{description}</p>
                )}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function Stat({ label, value, hint }) {
    return (
        <section className="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_14px_32px_-24px_rgba(15,23,42,0.16)] transition hover:-translate-y-0.5 hover:border-sky-300/60 hover:shadow-[0_16px_36px_-20px_rgba(2,132,199,0.35)]">
            <div className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-sky-500 via-cyan-400 to-amber-400 opacity-90" />
            <div className="text-sm font-medium text-slate-500">{label}</div>
            <div className="mt-2 font-display text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                {value}
            </div>
            {hint && <div className="mt-1 text-xs text-slate-400">{hint}</div>}
        </section>
    );
}

export function Field({ label, error, children, className = '', htmlFor }) {
    return (
        <div className={`block min-w-0 space-y-1.5 text-sm ${className}`} data-field-error={error ? 'true' : undefined}>
            {label ? (
                <label htmlFor={htmlFor} className="font-medium text-slate-700">
                    {label}
                </label>
            ) : null}
            {children}
            {error && <span className="block text-xs font-medium text-rose-600">{error}</span>}
        </div>
    );
}

export function Badge({ children, variant = 'sky', className = '' }) {
    const variants = {
        sky: 'bg-sky-50 text-sky-900 ring-sky-200',
        cyan: 'bg-cyan-50 text-cyan-950 ring-cyan-200',
        gold: 'bg-amber-50 text-amber-950 ring-amber-200',
        emerald: 'bg-emerald-50 text-emerald-900 ring-emerald-200',
        slate: 'bg-slate-100 text-slate-800 ring-slate-200',
        rose: 'bg-rose-50 text-rose-900 ring-rose-200',
    };

    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${variants[variant] ?? variants.sky} ${className}`}
        >
            {children}
        </span>
    );
}

/**
 * Labeled fact chip for scannable list meta (Course, Due, Subject…).
 */
export function MetaChip({ label, value, tone = 'default', className = '' }) {
    const tones = {
        default: 'border-slate-200/90 bg-white text-slate-800',
        caution: 'border-amber-200 bg-amber-50 text-amber-950',
        danger: 'border-rose-200 bg-rose-50 text-rose-900',
        success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    };

    return (
        <span
            className={`inline-flex max-w-full items-baseline gap-1.5 rounded-xl border px-2.5 py-1.5 text-xs shadow-[0_1px_2px_rgba(15,23,42,0.03)] ${tones[tone] ?? tones.default} ${className}`}
        >
            <span className="shrink-0 font-medium text-slate-500">{label}</span>
            <span className="min-w-0 truncate font-semibold">{value}</span>
        </span>
    );
}

/**
 * Shared list row for portal lists (assignments, courses, resources).
 */
/**
 * Compact per-row action cluster (Accounts / Courses / Resources lists).
 */
export function RowActions({ children, className = '', align = 'start' }) {
    return (
        <div
            className={`flex flex-wrap items-center gap-2 ${align === 'end' ? 'sm:justify-end' : ''} ${className}`}
        >
            {children}
        </div>
    );
}

const rowActionToneClasses = {
    sky: 'border-slate-200 bg-white text-sky-700 hover:border-sky-300 hover:bg-sky-50 hover:text-sky-900',
    danger: 'border-slate-200 bg-white text-rose-700 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-900',
    neutral: 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900',
    emerald:
        'border-slate-200 bg-white text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900',
    violet: 'border-slate-200 bg-white text-violet-700 hover:border-violet-300 hover:bg-violet-50 hover:text-violet-900',
    primary:
        'border-sky-600 bg-sky-600 text-white shadow-[0_8px_18px_-12px_rgba(2,132,199,0.75)] hover:border-sky-500 hover:bg-sky-500',
};

const rowActionActiveClasses = {
    sky: 'border-sky-400 bg-sky-50 text-sky-800 ring-1 ring-sky-200 hover:border-sky-400 hover:bg-sky-50 hover:text-sky-800',
};

/**
 * Compact list/table row control. Prefer over ad-hoc Edit/Delete class strings.
 * Pass `as={Link}` for Inertia navigation; otherwise uses <a> when href is set, else <button>.
 */
export function RowAction({
    as,
    href,
    tone = 'neutral',
    active = false,
    className = '',
    type = 'button',
    children,
    ...props
}) {
    const Component = as ?? (href ? 'a' : 'button');
    const toneClass = active
        ? (rowActionActiveClasses[tone] ?? rowActionToneClasses[tone] ?? rowActionToneClasses.neutral)
        : (rowActionToneClasses[tone] ?? rowActionToneClasses.neutral);
    const classes = `inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold shadow-2xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/30 disabled:cursor-not-allowed disabled:opacity-60 ${toneClass} ${className}`;

    if (Component === 'button') {
        return (
            <button type={type} className={classes} {...props}>
                {children}
            </button>
        );
    }

    return (
        <Component href={href} className={classes} {...props}>
            {children}
        </Component>
    );
}

export function ListRow({
    title,
    meta,
    badges,
    actions,
    className = '',
    accent = 'sky',
    highlighted = false,
}) {
    const accents = {
        sky: 'from-sky-500 to-cyan-400',
        cyan: 'from-cyan-400 to-sky-500',
        emerald: 'from-emerald-500 to-teal-400',
        amber: 'from-amber-400 to-orange-400',
        rose: 'from-rose-500 to-pink-400',
        slate: 'from-slate-400 to-slate-500',
    };

    const titleNode =
        typeof title === 'string' || typeof title === 'number' ? (
            <div className="text-base font-semibold tracking-tight text-slate-900">{title}</div>
        ) : (
            title
        );

    return (
        <li
            className={`portal-list-row group relative overflow-hidden rounded-2xl border p-4 sm:p-5 transition ${
                highlighted
                    ? 'border-emerald-300 bg-emerald-50/90 shadow-[0_10px_28px_-18px_rgba(16,185,129,0.55)]'
                    : 'border-slate-200/90 bg-gradient-to-br from-white to-slate-50/80 hover:border-sky-300/70 hover:shadow-[0_14px_32px_-22px_rgba(2,132,199,0.35)]'
            } ${className}`}
        >
            <span
                className={`absolute inset-y-3 left-0 w-1 rounded-full bg-gradient-to-b ${accents[accent] ?? accents.sky} opacity-80 transition group-hover:opacity-100`}
                aria-hidden="true"
            />
            <div className="flex flex-col gap-4 pl-3 @md:flex-row @md:items-center @md:justify-between">
                <div className="min-w-0 flex-1">
                    {titleNode}
                    {meta ? <div className="mt-2.5 flex flex-wrap gap-2">{meta}</div> : null}
                    {badges ? <div className="mt-3 flex flex-wrap gap-2">{badges}</div> : null}
                </div>
                {actions ? (
                    <div className="flex shrink-0 flex-wrap items-center gap-2 @md:justify-end">{actions}</div>
                ) : null}
            </div>
        </li>
    );
}

export function EmptyState({ title, description }) {
    return (
        <div className="rounded-2xl border border-dashed border-slate-200/90 bg-gradient-to-b from-slate-50/90 to-white px-4 py-14 text-center">
            <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-[0_8px_24px_-16px_rgba(2,132,199,0.55)] ring-1 ring-sky-100">
                <span className="h-2.5 w-2.5 rounded-full bg-gradient-to-br from-sky-500 to-cyan-400" />
            </div>
            <div className="font-display text-base font-semibold text-slate-900">{title}</div>
            {description && <p className="mx-auto mt-1.5 max-w-sm text-sm leading-relaxed text-slate-500">{description}</p>}
        </div>
    );
}

export function MeetButton({ href, children = 'Join Meet', className = '' }) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noreferrer"
            className={`inline-flex items-center justify-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white shadow-[0_8px_20px_-12px_rgba(2,132,199,0.7)] transition hover:bg-sky-500 active:scale-[0.99] ${className}`}
        >
            <span>{children}</span>
            <span aria-hidden="true">↗</span>
        </a>
    );
}

export const inputClass =
    'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-base text-slate-900 shadow-[inset_0_1px_2px_rgba(15,23,42,0.03)] placeholder:text-slate-400 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-500/10 disabled:bg-slate-50 disabled:text-slate-500';

/** Display-only field look — muted so it does not read as editable. */
export const readonlyInputClass =
    'w-full cursor-default select-all rounded-xl border border-slate-300 bg-slate-200/80 px-3.5 py-2.5 text-base text-slate-600 outline-none shadow-none focus:border-slate-300 focus:ring-0';

/** Same as inputClass, with end padding for the shared select caret in app.css. Prefer on every <select>. */
export const selectClass =
    'w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-12 text-base text-slate-900 shadow-[inset_0_1px_2px_rgba(15,23,42,0.03)] outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-500/10 disabled:bg-slate-50 disabled:text-slate-500';

/** Safari-safe time control — keeps native type=time inside narrow grid columns. */
export const timeInputClass =
    'mt-1 block w-full min-w-0 max-w-full box-border appearance-none rounded-lg border border-slate-200 bg-white px-2 py-2 text-base text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-500/10 disabled:bg-slate-50 disabled:text-slate-500';

export const buttonClass =
    'inline-flex items-center justify-center rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-[0_12px_28px_-14px_rgba(2,132,199,0.85)] transition hover:bg-sky-500 hover:shadow-[0_14px_32px_-14px_rgba(2,132,199,0.9)] active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40 disabled:cursor-not-allowed disabled:opacity-60';

export const secondaryButtonClass =
    'inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:border-slate-300 hover:bg-slate-50 active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400/20 disabled:cursor-not-allowed disabled:opacity-60';

export const goldButtonClass =
    'inline-flex items-center justify-center rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-slate-950 shadow-[0_10px_24px_-12px_rgba(245,158,11,0.75)] transition hover:bg-amber-400 active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500/30 disabled:opacity-60';

export function initials(name = '') {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export function humanizeStatus(status = '') {
    if (!status) {
        return '';
    }

    return status.charAt(0).toUpperCase() + status.slice(1);
}

/**
 * Friendly portal datetime, e.g. "Tue, Oct 27 · 7:53 PM".
 */
export function formatPortalDateTime(value) {
    if (!value) {
        return '';
    }

    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const day = date.toLocaleDateString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
    const time = date.toLocaleTimeString(undefined, {
        hour: 'numeric',
        minute: '2-digit',
    });

    return `${day} · ${time}`;
}

export const quietButtonClass =
    'inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-xs transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/20 disabled:cursor-not-allowed disabled:opacity-60';
