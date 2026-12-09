import { useState } from 'react';
import { router, useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import UnsavedChangesBar from '../../Components/UnsavedChangesBar';
import {
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    buttonClass,
    inputClass,
    secondaryButtonClass,
} from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function ToggleRow({ item, checked, onChange }) {
    return (
        <label className="mb-0 flex min-h-[3.25rem] items-start gap-3 rounded-2xl border border-slate-200/90 bg-white px-3.5 py-3 text-sm text-slate-700 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition hover:border-slate-300">
            <input
                type="checkbox"
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
                className="mt-0.5 size-4 shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
            />
            <span className="min-w-0">
                <span className="block font-semibold text-slate-900">{item.label}</span>
                {item.description ? (
                    <span className="mt-1 block text-xs leading-relaxed text-slate-500">{item.description}</span>
                ) : null}
            </span>
        </label>
    );
}

function TabButton({ id, active, onClick, children }) {
    return (
        <button
            type="button"
            onClick={() => onClick(id)}
            className={`min-h-10 flex-1 rounded-xl px-3 py-2.5 text-sm font-semibold transition sm:flex-none sm:px-4 ${
                active
                    ? 'bg-slate-900 text-white shadow-sm'
                    : 'text-slate-600 hover:bg-white/80 hover:text-slate-900'
            }`}
        >
            {children}
        </button>
    );
}

function formatKb(bytes) {
    if (bytes == null) {
        return '—';
    }

    return `${Math.round(bytes / 1024)} KB`;
}

function DetailRow({ label, value, hint }) {
    return (
        <div className="flex flex-col gap-1 border-b border-slate-100 py-3 last:border-0 sm:flex-row sm:items-baseline sm:justify-between sm:gap-6">
            <dt className="shrink-0 text-sm text-slate-500">{label}</dt>
            <dd className="min-w-0 text-sm font-semibold text-slate-900 sm:text-right">
                <span className="break-all">{value}</span>
                {hint ? <span className="mt-1 block text-xs font-normal leading-relaxed text-slate-500">{hint}</span> : null}
            </dd>
        </div>
    );
}

function StatusDot({ ok }) {
    return (
        <span
            className={`mt-1 size-2.5 shrink-0 rounded-full ${ok ? 'bg-emerald-500' : 'bg-amber-500'}`}
            aria-hidden="true"
        />
    );
}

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

function OpsTab({ ops, admin_alert_email, early_teacher_joins, clearForm, onClearEarlyJoins, onSendTestMail }) {
    const health = ops?.health ?? {};
    const checklist = Array.isArray(health.checklist) ? health.checklist : [];
    const featurePhase = ops?.feature_phase ?? health.features ?? {};
    const environment = health.environment ?? {};
    const runtime = health.runtime ?? {};
    const frontend = health.frontend ?? {};
    const passing = checklist.filter((item) => item.ok).length;
    const failing = checklist.length - passing;

    return (
        <div className="space-y-5 sm:space-y-6">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {[
                    {
                        label: 'Environment',
                        value: environment.app_env || ops?.app_env || '—',
                        hint: (environment.app_debug ?? ops?.app_debug) ? 'Debug on' : 'Debug off',
                    },
                    {
                        label: 'Alert inbox',
                        value: admin_alert_email || '—',
                        hint: 'Admin alert destination',
                    },
                    {
                        label: 'Product phase',
                        value: featurePhase.phase ?? '—',
                        hint: featurePhase.public_site ? 'Public site on' : 'Public site off',
                    },
                    {
                        label: 'Health checks',
                        value: checklist.length ? `${passing}/${checklist.length}` : '—',
                        hint: failing > 0 ? `${failing} need attention` : 'All clear',
                    },
                ].map((card) => (
                    <section
                        key={card.label}
                        className="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:p-5"
                    >
                        <p className="text-xs font-medium text-slate-500">{card.label}</p>
                        <p className="mt-2 break-all text-lg font-semibold tracking-tight text-slate-900">{card.value}</p>
                        <p className="mt-1 text-xs text-slate-500">{card.hint}</p>
                    </section>
                ))}
            </div>

            <Panel className="!p-4 sm:!p-6">
                <PanelHeader
                    title="Platform"
                    description="Stack and deploy readout for developers only."
                />
                <div className="mt-1 grid gap-x-10 gap-y-2 lg:grid-cols-2">
                    <dl>
                        <DetailRow label="Site name" value={environment.app_name || '—'} />
                        <DetailRow label="Public URL" value={environment.app_url || ops?.app_url || '—'} />
                        <DetailRow
                            label="Environment"
                            value={environment.app_env || ops?.app_env || '—'}
                            hint={(environment.app_debug ?? ops?.app_debug) ? 'Debug is on' : 'Debug is off'}
                        />
                        <DetailRow label="Deploy version" value={environment.git_sha || '—'} />
                        <DetailRow label="Timezone" value={environment.timezone || '—'} />
                        <DetailRow
                            label="Product phase"
                            value={featurePhase.phase ?? '—'}
                            hint={featurePhase.public_site ? 'Public site on' : 'Public site off'}
                        />
                    </dl>
                    <dl>
                        <DetailRow label="PHP" value={environment.php_version || '—'} />
                        <DetailRow label="Laravel" value={environment.laravel_version || '—'} />
                        <DetailRow
                            label="Queue"
                            value={runtime.queue_connection || '—'}
                            hint={`Pending: ${runtime.pending_jobs == null ? 'n/a' : runtime.pending_jobs} · Failed: ${runtime.failed_jobs ?? 0}`}
                        />
                        <DetailRow
                            label="Mail"
                            value={runtime.mail_mailer || ops?.mail_mailer || '—'}
                            hint={
                                runtime.mail_from_set || ops?.mail_from
                                    ? 'From address set'
                                    : 'From address missing'
                            }
                        />
                        <DetailRow
                            label="Storage"
                            value={runtime.storage_writable ? 'Writable' : 'Not writable'}
                        />
                        <DetailRow
                            label="Speed budget"
                            value={frontend.within_budget ? 'Within limit' : 'Over limit'}
                            hint={formatKb(frontend.entry_gzip_bytes)}
                        />
                    </dl>
                </div>
            </Panel>

            <Panel className="!p-4 sm:!p-6">
                <div className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <PanelHeader title="Ops shortcuts" description="Mail path, join window, and a quick alert test." />
                    <button type="button" onClick={onSendTestMail} className={`${secondaryButtonClass} shrink-0`}>
                        Send test alert mail
                    </button>
                </div>
                <dl className="mt-4 grid gap-x-8 gap-y-0 sm:grid-cols-2 lg:grid-cols-3">
                    <DetailRow label="Mail host" value={ops?.mail_host || '—'} />
                    <DetailRow label="Mail from" value={ops?.mail_from || '—'} />
                    <DetailRow label="Test mode" value={ops?.test_mode ? 'on' : 'off'} />
                    <DetailRow label="Join early minutes" value={ops?.meet_join_early_minutes ?? '—'} />
                    <DetailRow
                        label="Phase 2 / 3"
                        value={`${featurePhase.phase2 ? 'yes' : 'no'} / ${featurePhase.phase3 ? 'yes' : 'no'}`}
                    />
                    <DetailRow label="Alert inbox" value={admin_alert_email || '—'} />
                </dl>
            </Panel>

            <Panel className="!p-4 sm:!p-6">
                <PanelHeader
                    title="Health checklist"
                    description="Same checks as System health — quick ops view."
                />
                {checklist.length === 0 ? (
                    <p className="mt-2 text-sm text-slate-500">No checklist items available.</p>
                ) : (
                    <ul className="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                        {checklist.map((item) => (
                            <li
                                key={item.id}
                                className={`flex min-h-[4.5rem] items-start gap-3 rounded-2xl border px-3.5 py-3.5 text-sm ${
                                    item.ok
                                        ? 'border-emerald-200/80 bg-emerald-50/50 text-emerald-950'
                                        : 'border-amber-200/80 bg-amber-50/60 text-amber-950'
                                }`}
                            >
                                <StatusDot ok={item.ok} />
                                <span className="min-w-0">
                                    <span className="block font-semibold leading-snug">{item.label}</span>
                                    <span className="mt-1 block text-xs leading-relaxed opacity-80">
                                        {item.detail}
                                    </span>
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>

            <Panel className="!p-4 sm:!p-6">
                <PanelHeader
                    title="Clear early teacher joins"
                    description="Only lists classes that have not ended yet. Clear resets the teacher Join Meet mark only (not student attendance). Leave past classes alone — an early click still means the teacher joined."
                />
                {early_teacher_joins.length === 0 ? (
                    <p className="mt-2 text-sm text-slate-500">No early teacher joins found.</p>
                ) : (
                    <div className="mt-3 space-y-4">
                        <ul className="grid max-h-80 gap-2.5 overflow-y-auto sm:grid-cols-2">
                            {early_teacher_joins.map((row) => (
                                <li
                                    key={row.id}
                                    className="rounded-2xl border border-amber-200/80 bg-amber-50/50 px-3.5 py-3 text-sm text-slate-700"
                                >
                                    <span className="block font-semibold text-slate-900">
                                        #{row.id} {row.title}
                                    </span>
                                    <span className="mt-1.5 block text-xs leading-relaxed text-slate-600">
                                        {row.teacher ?? 'No teacher'}
                                        <br />
                                        Starts {formatWhen(row.starts_at)}
                                        <br />
                                        Joined {formatWhen(row.teacher_joined_at)}
                                        <br />
                                        Window opens {formatWhen(row.opens_at)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <form onSubmit={onClearEarlyJoins} className="space-y-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                            <label className="flex items-start gap-3 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={clearForm.data.confirm}
                                    onChange={(e) => clearForm.setData('confirm', e.target.checked)}
                                    className="mt-0.5 size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                                />
                                <span>
                                    I understand this clears {early_teacher_joins.length} early join mark
                                    {early_teacher_joins.length === 1 ? '' : 's'}.
                                </span>
                            </label>
                            {clearForm.errors.confirm ? (
                                <p className="text-xs font-medium text-rose-600">{clearForm.errors.confirm}</p>
                            ) : null}
                            <button
                                type="submit"
                                disabled={clearForm.processing || !clearForm.data.confirm}
                                className="inline-flex items-center justify-center rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-500 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Clear early joins
                            </button>
                        </form>
                    </div>
                )}
            </Panel>
        </div>
    );
}

function SettingsTab({ settings }) {
    const { data, setData, post, processing, errors, progress, isDirty, reset } = useForm({
        site_name: settings.site_name ?? '',
        tagline: settings.tagline ?? '',
        support_email: settings.support_email ?? '',
        login_heading: settings.login_heading ?? '',
        login_subheading: settings.login_subheading ?? '',
        footer_text: settings.footer_text ?? '',
        whatsapp_enabled: Boolean(settings.whatsapp_enabled),
        whatsapp_phone: settings.whatsapp_phone ?? '',
        whatsapp_position: settings.whatsapp_position === 'left' ? 'left' : 'right',
        whatsapp_hover_text: settings.whatsapp_hover_text ?? 'Chat with us',
        whatsapp_default_message:
            settings.whatsapp_default_message ?? 'Hi! I would like to know more about NMF Tutors.',
        meet_join_early_minutes: settings.meet_join_early_minutes ?? 10,
        document_max_mb: [5, 10, 15, 20].includes(Number(settings.document_max_mb))
            ? Number(settings.document_max_mb)
            : 10,
        assistant_enabled: settings.assistant_enabled !== false,
        logo: null,
        favicon: null,
        remove_logo: false,
        remove_favicon: false,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/admin/developer/settings', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setData((current) => ({
                    ...current,
                    logo: null,
                    favicon: null,
                    remove_logo: false,
                    remove_favicon: false,
                }));
            },
            onError: () => queueMicrotask(focusFirstFieldError),
        });
    };

    return (
        <form
            onSubmit={submit}
            className={`grid grid-cols-1 items-start gap-5 sm:gap-6 xl:grid-cols-12 xl:gap-8 ${isDirty ? 'pb-24' : ''}`}
        >
            <div className="min-w-0 space-y-5 sm:space-y-6 xl:col-span-7">
                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader title="Portal identity" description="Shown across admin, teacher, and student portals." />
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <Field label="Site name" error={errors.site_name} className="sm:col-span-2">
                            <input
                                className={inputClass}
                                value={data.site_name}
                                onChange={(e) => setData('site_name', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Tagline" error={errors.tagline} className="sm:col-span-2">
                            <input
                                className={inputClass}
                                value={data.tagline}
                                onChange={(e) => setData('tagline', e.target.value)}
                                placeholder="Where Learning Meets Success!"
                            />
                        </Field>
                        <Field label="Support email" error={errors.support_email}>
                            <input
                                className={inputClass}
                                type="email"
                                value={data.support_email}
                                onChange={(e) => setData('support_email', e.target.value)}
                                placeholder="support@nmftutors.com"
                            />
                        </Field>
                        <Field label="Footer text" error={errors.footer_text}>
                            <input
                                className={inputClass}
                                value={data.footer_text}
                                onChange={(e) => setData('footer_text', e.target.value)}
                            />
                        </Field>
                    </div>
                </Panel>

                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader title="Login page copy" description="Guest welcome text on the sign-in screen." />
                    <div className="mt-4 space-y-4">
                        <Field label="Login heading" error={errors.login_heading}>
                            <input
                                className={inputClass}
                                value={data.login_heading}
                                onChange={(e) => setData('login_heading', e.target.value)}
                            />
                        </Field>
                        <Field label="Login subheading" error={errors.login_subheading}>
                            <textarea
                                className={inputClass}
                                rows="2"
                                value={data.login_subheading}
                                onChange={(e) => setData('login_subheading', e.target.value)}
                            />
                        </Field>
                    </div>
                </Panel>

                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader
                        title="Live class join window"
                        description="When students can use the portal Join Meet button."
                    />
                    <div className="mt-4 max-w-xs">
                        <Field label="Minutes before class start" error={errors.meet_join_early_minutes}>
                            <input
                                className={inputClass}
                                type="number"
                                min="1"
                                max="10"
                                step="1"
                                value={data.meet_join_early_minutes}
                                onChange={(e) =>
                                    setData(
                                        'meet_join_early_minutes',
                                        e.target.value === '' ? '' : Number(e.target.value),
                                    )
                                }
                                required
                            />
                        </Field>
                        <p className="mt-2 text-xs leading-relaxed text-slate-500">
                            Students can join from this many minutes before class starts until class ends (1–10).
                        </p>
                    </div>
                </Panel>

                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader
                        title="Document uploads"
                        description="Max size for assignment files, CVs, resources, and registration uploads."
                    />
                    <div className="mt-4 max-w-xs">
                        <Field label="Maximum file size" error={errors.document_max_mb}>
                            <select
                                className={inputClass}
                                value={data.document_max_mb}
                                onChange={(e) => setData('document_max_mb', Number(e.target.value))}
                                required
                            >
                                <option value={5}>5 MB</option>
                                <option value={10}>10 MB</option>
                                <option value={15}>15 MB</option>
                                <option value={20}>20 MB</option>
                            </select>
                        </Field>
                        <p className="mt-2 text-xs leading-relaxed text-slate-500">
                            Portal hints and validation update immediately after save. Images and branding assets keep
                            their own smaller limits.
                        </p>
                    </div>
                </Panel>

                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader
                        title="AI Portal Assistant"
                        description="Floating help bubble for signed-in students and teachers."
                    />
                    <label className="mt-4 flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 px-3.5 py-3.5 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.assistant_enabled}
                            onChange={(e) => setData('assistant_enabled', e.target.checked)}
                            className="mt-0.5 size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                        />
                        <span>
                            <span className="font-semibold text-slate-900">
                                Enable AI assistant on student and teacher portals
                            </span>
                            <span className="mt-1 block text-xs leading-relaxed text-slate-500">
                                Knowledge articles stay under System → Assistant articles for Super Admins.
                            </span>
                        </span>
                    </label>
                </Panel>

                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader title="WhatsApp widget" description="Floating chat button on the public website." />
                    <div className="mt-4 space-y-4">
                        <label className="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 px-3.5 py-3.5 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={data.whatsapp_enabled}
                                onChange={(e) => setData('whatsapp_enabled', e.target.checked)}
                                className="mt-0.5 size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                            />
                            <span className="font-semibold text-slate-900">Enable WhatsApp button</span>
                        </label>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="WhatsApp phone number" error={errors.whatsapp_phone} className="sm:col-span-2">
                                <input
                                    className={inputClass}
                                    value={data.whatsapp_phone}
                                    onChange={(e) => setData('whatsapp_phone', e.target.value)}
                                    disabled={!data.whatsapp_enabled}
                                />
                            </Field>
                            <Field label="Hover text" error={errors.whatsapp_hover_text}>
                                <input
                                    className={inputClass}
                                    value={data.whatsapp_hover_text}
                                    onChange={(e) => setData('whatsapp_hover_text', e.target.value)}
                                    disabled={!data.whatsapp_enabled}
                                />
                            </Field>
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-slate-700">Icon position</legend>
                                <div className="grid grid-cols-2 gap-2">
                                    {[
                                        ['left', 'Bottom left'],
                                        ['right', 'Bottom right'],
                                    ].map(([value, label]) => (
                                        <label
                                            key={value}
                                            className={`flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-sm ${
                                                data.whatsapp_position === value
                                                    ? 'border-sky-300 bg-sky-50 text-sky-900'
                                                    : 'border-slate-200 bg-white text-slate-700'
                                            } ${!data.whatsapp_enabled ? 'opacity-50' : ''}`}
                                        >
                                            <input
                                                type="radio"
                                                name="whatsapp_position"
                                                value={value}
                                                checked={data.whatsapp_position === value}
                                                onChange={() => setData('whatsapp_position', value)}
                                                disabled={!data.whatsapp_enabled}
                                                className="text-sky-600 focus:ring-sky-500/20"
                                            />
                                            {label}
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            <Field
                                label="Default chat message"
                                error={errors.whatsapp_default_message}
                                className="sm:col-span-2"
                            >
                                <textarea
                                    className={inputClass}
                                    rows="3"
                                    value={data.whatsapp_default_message}
                                    onChange={(e) => setData('whatsapp_default_message', e.target.value)}
                                    disabled={!data.whatsapp_enabled}
                                />
                            </Field>
                        </div>
                    </div>
                </Panel>
            </div>

            <div className="min-w-0 space-y-5 sm:space-y-6 xl:col-span-5">
                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader title="Logo" description="PNG, JPG, WEBP · max 2MB" />
                    <div className="mb-4 mt-4 flex items-center justify-center rounded-2xl border border-slate-200 bg-brand-navy p-6">
                        <img
                            src={data.logo ? URL.createObjectURL(data.logo) : settings.logo_url}
                            alt="Current logo"
                            className="max-h-20 w-auto object-contain"
                        />
                    </div>
                    <Field label="Upload new logo" error={errors.logo}>
                        <input
                            className={inputClass}
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            onChange={(e) => setData('logo', e.target.files?.[0] ?? null)}
                        />
                    </Field>
                    {settings.has_custom_logo ? (
                        <label className="mt-3 flex items-center gap-2 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                checked={data.remove_logo}
                                onChange={(e) => setData('remove_logo', e.target.checked)}
                                className="size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                            />
                            Restore default logo
                        </label>
                    ) : null}
                </Panel>

                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader title="Favicon" description="PNG, JPG, WEBP, or ICO · max 512KB" />
                    <div className="mb-4 mt-4 flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-6">
                        <img
                            src={data.favicon ? URL.createObjectURL(data.favicon) : settings.favicon_url}
                            alt="Current favicon"
                            className="h-12 w-12 object-contain"
                        />
                    </div>
                    <Field label="Upload new favicon" error={errors.favicon}>
                        <input
                            className={inputClass}
                            type="file"
                            accept="image/png,image/jpeg,image/webp,image/x-icon,.ico"
                            onChange={(e) => setData('favicon', e.target.files?.[0] ?? null)}
                        />
                    </Field>
                    {settings.has_custom_favicon ? (
                        <label className="mt-3 flex items-center gap-2 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                checked={data.remove_favicon}
                                onChange={(e) => setData('remove_favicon', e.target.checked)}
                                className="size-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                            />
                            Restore default favicon
                        </label>
                    ) : null}
                </Panel>
            </div>

            {isDirty ? (
                <UnsavedChangesBar
                    className="xl:col-span-12"
                    processing={processing}
                    progress={progress}
                    onDiscard={() => reset()}
                    saveLabel="Save settings"
                />
            ) : null}
        </form>
    );
}

function EmailTab({ email, admin_alert_email }) {
    const { data, setData, post, processing, errors, isDirty, reset } = useForm({
        toggles: { ...(email?.toggles ?? {}) },
        admin_alert_email: admin_alert_email ?? email?.admin_alert_email ?? '',
    });

    const catalog = Array.isArray(email?.catalog) ? email.catalog : [];
    const locked = Array.isArray(email?.locked) ? email.locked : [];

    const setToggle = (key, enabled) => {
        setData('toggles', {
            ...data.toggles,
            [key]: enabled,
        });
    };

    const submit = (event) => {
        event.preventDefault();
        post('/admin/developer/email-notifications', {
            preserveScroll: true,
            onError: () => queueMicrotask(focusFirstFieldError),
        });
    };

    return (
        <form onSubmit={submit} className={`space-y-5 sm:space-y-6 ${isDirty ? 'pb-24' : ''}`}>
            <Panel className="!p-4 sm:!p-6">
                <PanelHeader
                    title="Admin alert inbox"
                    description="All admin alert emails go to this address once. Admin login emails stay unchanged."
                />
                <div className="mt-5 max-w-xl space-y-2.5">
                    <label htmlFor="developer-alert-email" className="block text-sm font-medium text-slate-700">
                        Email address
                    </label>
                    <input
                        id="developer-alert-email"
                        type="email"
                        value={data.admin_alert_email}
                        onChange={(e) => setData('admin_alert_email', e.target.value)}
                        className={inputClass}
                        placeholder="nmftutors@gmail.com"
                        autoComplete="email"
                        required
                    />
                    {errors.admin_alert_email ? (
                        <p className="text-xs font-medium text-rose-600">{errors.admin_alert_email}</p>
                    ) : (
                        <p className="text-xs leading-relaxed text-slate-500">
                            Portal alerts still appear for every active admin. This inbox is for the shared email copy
                            only.
                        </p>
                    )}
                </div>
            </Panel>

            {catalog.map((group) => (
                <Panel key={group.id} className="!p-4 sm:!p-6">
                    <PanelHeader title={group.title} description={group.description} />
                    <div className="mt-4 grid gap-3 sm:grid-cols-2">
                        {group.items.map((item) => {
                            if (Array.isArray(item.children) && item.children.length > 0) {
                                return (
                                    <div key={item.label} className="space-y-2.5 sm:col-span-2">
                                        <div>
                                            <p className="text-sm font-semibold text-slate-900">{item.label}</p>
                                            {item.description ? (
                                                <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                                    {item.description}
                                                </p>
                                            ) : null}
                                        </div>
                                        <div className="grid gap-2.5 border-l-2 border-slate-200 pl-3 sm:grid-cols-2 sm:pl-4">
                                            {item.children.map((child) => (
                                                <ToggleRow
                                                    key={child.key}
                                                    item={child}
                                                    checked={Boolean(data.toggles[child.key])}
                                                    onChange={(enabled) => setToggle(child.key, enabled)}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                );
                            }

                            return (
                                <ToggleRow
                                    key={item.key}
                                    item={item}
                                    checked={Boolean(data.toggles[item.key])}
                                    onChange={(enabled) => setToggle(item.key, enabled)}
                                />
                            );
                        })}
                    </div>
                </Panel>
            ))}

            <Panel className="!p-4 sm:!p-6">
                <PanelHeader
                    title="Always on"
                    description="Required for account access — these cannot be turned off."
                />
                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                    {locked.map((item) => (
                        <div
                            key={item.label}
                            className="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50/60 px-3.5 py-3 text-sm text-slate-700"
                        >
                            <input
                                type="checkbox"
                                checked
                                disabled
                                className="mt-0.5 size-4 rounded border-slate-300 text-sky-600 opacity-60"
                            />
                            <span>
                                <span className="font-semibold text-slate-900">{item.label}</span>
                                <span className="mt-1 block text-xs leading-relaxed text-slate-500">
                                    {item.description}
                                </span>
                            </span>
                        </div>
                    ))}
                </div>
            </Panel>

            {errors.toggles ? (
                <Field error={errors.toggles}>
                    <span className="sr-only">Toggle errors</span>
                </Field>
            ) : null}

            {isDirty ? (
                <UnsavedChangesBar
                    processing={processing}
                    onDiscard={() => reset()}
                    saveLabel="Save email settings"
                />
            ) : null}
        </form>
    );
}

export default function DeveloperPortal({
    settings,
    email,
    admin_alert_email,
    early_teacher_joins = [],
    ops = {},
}) {
    const { flash } = usePage().props;
    const [tab, setTab] = useState('ops');
    const clearForm = useForm({ confirm: false });

    const sendTestMail = () => {
        router.post('/admin/developer/test-mail', {}, { preserveScroll: true });
    };

    const clearEarlyJoins = (event) => {
        event.preventDefault();
        clearForm.post('/admin/developer/clear-early-joins', {
            preserveScroll: true,
            onSuccess: () => clearForm.reset('confirm'),
        });
    };

    return (
        <AppLayout title="Developer">
            <div className="mx-auto w-full max-w-7xl">
                <PageHeader
                    title="Developer"
                    description="Private ops, branding, and email controls. Allowlisted developers only."
                />

                {(flash?.success || flash?.error) && (
                    <div
                        className={`mb-5 rounded-2xl border px-4 py-3 text-sm ${
                            flash.error
                                ? 'border-rose-200 bg-rose-50 text-rose-800'
                                : 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        }`}
                    >
                        {flash.error || flash.success}
                    </div>
                )}

                <div
                    className="mb-6 flex gap-1 rounded-2xl border border-slate-200/90 bg-slate-100/80 p-1.5 shadow-[inset_0_1px_2px_rgba(15,23,42,0.03)]"
                    role="tablist"
                    aria-label="Developer sections"
                >
                    <TabButton id="ops" active={tab === 'ops'} onClick={setTab}>
                        Ops & health
                    </TabButton>
                    <TabButton id="settings" active={tab === 'settings'} onClick={setTab}>
                        Branding & settings
                    </TabButton>
                    <TabButton id="email" active={tab === 'email'} onClick={setTab}>
                        Email notifications
                    </TabButton>
                </div>

                {tab === 'ops' ? (
                    <OpsTab
                        ops={ops}
                        admin_alert_email={admin_alert_email}
                        early_teacher_joins={early_teacher_joins}
                        clearForm={clearForm}
                        onClearEarlyJoins={clearEarlyJoins}
                        onSendTestMail={sendTestMail}
                    />
                ) : null}

                {tab === 'settings' ? <SettingsTab settings={settings ?? {}} /> : null}

                {tab === 'email' ? (
                    <EmailTab email={email ?? {}} admin_alert_email={admin_alert_email} />
                ) : null}
            </div>
        </AppLayout>
    );
}
