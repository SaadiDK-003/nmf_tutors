import { useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import UnsavedChangesBar from '../../Components/UnsavedChangesBar';
import { Field, PageHeader, Panel, PanelHeader, inputClass } from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

export default function Settings({ settings }) {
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
        assistant_enabled: settings.assistant_enabled !== false,
        logo: null,
        favicon: null,
        remove_logo: false,
        remove_favicon: false,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/admin/settings', {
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
            onError: () => queueMicrotask(focusFirstFieldError)
        });
    };

    return (
        <AppLayout title="Settings">
            <PageHeader
                title="Branding & settings"
                description="Update the portal logo, favicon, and public-facing copy without code changes."
            />

            <form
                onSubmit={submit}
                className={`grid grid-cols-1 items-start gap-6 xl:grid-cols-12 xl:gap-8 ${isDirty ? 'pb-24' : ''}`}
            >
                <div className="min-w-0 space-y-6 xl:col-span-7">
                    <Panel>
                        <PanelHeader title="Portal identity" description="Shown across the admin, teacher, and student portals" />
                        <div className="space-y-4">
                            <Field label="Site name" error={errors.site_name}>
                                <input
                                    className={inputClass}
                                    value={data.site_name}
                                    onChange={(e) => setData('site_name', e.target.value)}
                                    required
                                />
                            </Field>
                            <Field label="Tagline" error={errors.tagline}>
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
                                    placeholder="Live tutoring with clear schedules and focused learning."
                                />
                            </Field>
                        </div>
                    </Panel>

                    <Panel>
                        <PanelHeader title="Login page copy" description="Customize the guest welcome text" />
                        <div className="space-y-4">
                            <Field label="Login heading" error={errors.login_heading}>
                                <input
                                    className={inputClass}
                                    value={data.login_heading}
                                    onChange={(e) => setData('login_heading', e.target.value)}
                                    placeholder="Welcome back"
                                />
                            </Field>
                            <Field label="Login subheading" error={errors.login_subheading}>
                                <textarea
                                    className={inputClass}
                                    rows="2"
                                    value={data.login_subheading}
                                    onChange={(e) => setData('login_subheading', e.target.value)}
                                    placeholder="Sign in to your classes, timetable, and alerts"
                                />
                            </Field>
                        </div>
                    </Panel>

                    <Panel>
                        <PanelHeader
                            title="Live class join window"
                            description="When students can use the portal Join Meet button"
                        />
                        <div className="space-y-4">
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
                                <p className="mt-1 text-xs text-slate-500">
                                    Students can join from this many minutes before class starts until class ends
                                    (1–10).
                                </p>
                            </Field>
                        </div>
                    </Panel>

                    <Panel>
                        <PanelHeader
                            title="AI Portal Assistant"
                            description="Floating help bubble for signed-in students and teachers"
                        />
                        <label className="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                checked={data.assistant_enabled}
                                onChange={(e) => setData('assistant_enabled', e.target.checked)}
                                className="mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                            />
                            <span>
                                <span className="font-semibold text-slate-900">
                                    Enable AI assistant on student and teacher portals
                                </span>
                                <span className="mt-0.5 block text-xs text-slate-500">
                                    Does not appear on the public website or admin screens. Knowledge articles are
                                    managed under System → Assistant articles.
                                </span>
                            </span>
                        </label>
                        {errors.assistant_enabled ? (
                            <p className="mt-2 text-xs text-rose-600">{errors.assistant_enabled}</p>
                        ) : null}
                    </Panel>

                    <Panel>
                        <PanelHeader
                            title="WhatsApp widget"
                            description="Floating chat button on the public website"
                        />
                        <div className="space-y-4">
                            <label className="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={data.whatsapp_enabled}
                                    onChange={(e) => setData('whatsapp_enabled', e.target.checked)}
                                    className="mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                                />
                                <span>
                                    <span className="font-semibold text-slate-900">Enable WhatsApp button</span>
                                    <span className="mt-0.5 block text-xs text-slate-500">
                                        Shows a floating chat icon on public pages when a phone number is set.
                                    </span>
                                </span>
                            </label>

                            <Field label="WhatsApp phone number" error={errors.whatsapp_phone}>
                                <input
                                    className={inputClass}
                                    value={data.whatsapp_phone}
                                    onChange={(e) => setData('whatsapp_phone', e.target.value)}
                                    placeholder="+92 300 1234567"
                                    disabled={!data.whatsapp_enabled}
                                />
                            </Field>

                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-slate-700">Icon position</legend>
                                <div className="flex flex-wrap gap-3">
                                    {[
                                        ['left', 'Bottom left'],
                                        ['right', 'Bottom right'],
                                    ].map(([value, label]) => (
                                        <label
                                            key={value}
                                            className={`flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2 text-sm ${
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
                                {errors.whatsapp_position && (
                                    <p className="text-xs text-rose-600">{errors.whatsapp_position}</p>
                                )}
                            </fieldset>

                            <Field label="Hover text" error={errors.whatsapp_hover_text}>
                                <input
                                    className={inputClass}
                                    value={data.whatsapp_hover_text}
                                    onChange={(e) => setData('whatsapp_hover_text', e.target.value)}
                                    placeholder="Chat with us"
                                    disabled={!data.whatsapp_enabled}
                                />
                            </Field>

                            <Field label="Default chat message" error={errors.whatsapp_default_message}>
                                <textarea
                                    className={inputClass}
                                    rows="3"
                                    value={data.whatsapp_default_message}
                                    onChange={(e) => setData('whatsapp_default_message', e.target.value)}
                                    placeholder="Hi! I would like to know more about NMF Tutors."
                                    disabled={!data.whatsapp_enabled}
                                />
                                <p className="mt-1.5 text-xs text-slate-500">
                                    Prefills the first message when someone opens the chat.
                                </p>
                            </Field>
                        </div>
                    </Panel>
                </div>

                <div className="min-w-0 space-y-6 xl:col-span-5">
                    <Panel>
                        <PanelHeader title="Logo" description="PNG, JPG, WEBP, or SVG · max 2MB" />
                        <div className="mb-4 flex items-center justify-center rounded-2xl border border-slate-200 bg-brand-navy p-6">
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
                                accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                onChange={(e) => setData('logo', e.target.files?.[0] ?? null)}
                            />
                        </Field>
                        {settings.has_custom_logo && (
                            <label className="mt-3 flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={data.remove_logo}
                                    onChange={(e) => setData('remove_logo', e.target.checked)}
                                    className="rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                                />
                                Restore default logo
                            </label>
                        )}
                    </Panel>

                    <Panel>
                        <PanelHeader title="Favicon" description="PNG, JPG, WEBP, or ICO · max 512KB" />
                        <div className="mb-4 flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-6">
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
                        {settings.has_custom_favicon && (
                            <label className="mt-3 flex items-center gap-2 text-sm text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={data.remove_favicon}
                                    onChange={(e) => setData('remove_favicon', e.target.checked)}
                                    className="rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                                />
                                Restore default favicon
                            </label>
                        )}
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
        </AppLayout>
    );
}
