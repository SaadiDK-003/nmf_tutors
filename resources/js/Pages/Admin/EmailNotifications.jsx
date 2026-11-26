import { useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import UnsavedChangesBar from '../../Components/UnsavedChangesBar';
import { Field, PageHeader, Panel, PanelHeader, inputClass } from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function ToggleRow({ item, checked, onChange }) {
    return (
        <label className="mb-0 flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700">
            <input
                type="checkbox"
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
                className="mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
            />
            <span>
                <span className="font-semibold text-slate-900">{item.label}</span>
                {item.description ? (
                    <span className="mt-0.5 block text-xs text-slate-500">{item.description}</span>
                ) : null}
            </span>
        </label>
    );
}

export default function EmailNotifications({ toggles, catalog, locked, admin_alert_email }) {
    const { data, setData, post, processing, errors, isDirty, reset } = useForm({
        toggles: { ...toggles },
        admin_alert_email: admin_alert_email ?? '',
    });

    const setToggle = (key, enabled) => {
        setData('toggles', {
            ...data.toggles,
            [key]: enabled,
        });
    };

    const submit = (event) => {
        event.preventDefault();
        post('/admin/email-notifications', {
            preserveScroll: true,
            onError: () => queueMicrotask(focusFirstFieldError),
        });
    };

    return (
        <AppLayout title="Email Notifications">
            <PageHeader
                title="Email Notifications"
                description="Turn individual outbound emails on or off. Portal alerts always keep sending."
            />

            <form onSubmit={submit} className={`space-y-6 ${isDirty ? 'pb-24' : ''}`}>
                <Panel className="!p-4 sm:!p-6">
                    <PanelHeader
                        title="Admin alert inbox"
                        description="All admin alert emails go to this address once. Admin login emails stay unchanged; portal alerts still appear for every active admin."
                    />
                    <div className="mt-5 max-w-xl space-y-2.5">
                        <label htmlFor="admin-alert-email" className="block text-sm font-medium text-slate-700">
                            Email address
                        </label>
                        <input
                            id="admin-alert-email"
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
                                Shared inbox for alert emails only — not each admin’s login address.
                            </p>
                        )}
                    </div>
                </Panel>

                {catalog.map((group) => (
                    <Panel key={group.id} className="!p-3 lg:!p-6">
                        <PanelHeader title={group.title} description={group.description} />
                        <div className="grid gap-4 lg:grid-cols-2">
                            {group.items.map((item) => {
                                if (Array.isArray(item.children) && item.children.length > 0) {
                                    return (
                                        <div key={item.label} className="space-y-2">
                                            <div>
                                                <p className="text-sm font-semibold text-slate-900">{item.label}</p>
                                                {item.description ? (
                                                    <p className="mt-0.5 text-xs text-slate-500">{item.description}</p>
                                                ) : null}
                                            </div>
                                            <div className="grid gap-2 border-l-2 border-slate-200 pl-3">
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

                <Panel className="!p-3 lg:!p-6">
                    <PanelHeader
                        title="Always on"
                        description="These emails cannot be disabled because they are required for account access."
                    />
                    <div className="space-y-3">
                        {locked.map((item) => (
                            <div
                                key={item.label}
                                className="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-slate-700"
                            >
                                <input
                                    type="checkbox"
                                    checked
                                    disabled
                                    className="mt-0.5 rounded border-slate-300 text-sky-600 opacity-60"
                                />
                                <span>
                                    <span className="font-semibold text-slate-900">{item.label}</span>
                                    <span className="mt-0.5 block text-xs text-slate-500">{item.description}</span>
                                </span>
                            </div>
                        ))}
                    </div>
                </Panel>

                {errors.toggles && (
                    <Field error={errors.toggles}>
                        <span className="sr-only">Toggle errors</span>
                    </Field>
                )}

                {isDirty ? (
                    <UnsavedChangesBar
                        processing={processing}
                        onDiscard={() => reset()}
                        saveLabel="Save email settings"
                    />
                ) : null}
            </form>
        </AppLayout>
    );
}
