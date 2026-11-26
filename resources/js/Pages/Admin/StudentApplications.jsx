import { router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import ExportToolbar from '../../Components/ExportToolbar';
import { Badge, EmptyState, PageHeader, Panel, PanelHeader, buttonClass, inputClass, secondaryButtonClass } from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';

const statusVariant = {
    pending: 'gold',
    approved: 'emerald',
    rejected: 'rose',
};

const statusLabel = {
    pending: 'Needs review',
    approved: 'Approved',
    rejected: 'Rejected',
};

function applicationDateLabel(app) {
    if (app.registration_status === 'approved') {
        const when = app.registration_reviewed_at || app.created_at;
        return when ? `Approved on ${new Date(when).toLocaleDateString()}` : null;
    }

    if (app.registration_status === 'rejected') {
        const when = app.registration_reviewed_at || app.created_at;
        return when ? `Rejected ${new Date(when).toLocaleDateString()}` : null;
    }

    if (app.created_at) {
        return `Applied ${new Date(app.created_at).toLocaleDateString()}`;
    }

    return null;
}

function Detail({ label, children }) {
    return (
        <div>
            <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</div>
            <div className="mt-1 text-sm text-slate-700">{children || '—'}</div>
        </div>
    );
}

function ChipList({ items = [] }) {
    if (!items.length) {
        return <span className="text-sm text-slate-500">—</span>;
    }

    return (
        <div className="mt-2 flex flex-wrap gap-2">
            {items.map((item) => (
                <span key={item} className="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">
                    {item}
                </span>
            ))}
        </div>
    );
}

export default function StudentApplications({
    applications = [],
    customFieldValues = {},
    customFields = [],
    pendingCount = 0,
    focusApplicantId = null,
}) {
    const { flash, errors } = usePage().props;
    const [notes, setNotes] = useState({});
    const [loginEmails, setLoginEmails] = useState(() => {
        const initial = {};

        for (const app of applications) {
            const email = typeof app.email === 'string' ? app.email.trim() : '';
            if (
                app.registration_status === 'pending' &&
                email !== '' &&
                !email.endsWith('@students.nmf.local')
            ) {
                initial[app.id] = email;
            }
        }

        return initial;
    });
    const [notificationEmails, setNotificationEmails] = useState(() => {
        const initial = {};

        for (const app of applications) {
            initial[app.id] = typeof app.notification_email === 'string' ? app.notification_email : '';
        }

        return initial;
    });
    const defaultOpenId = useMemo(() => {
        if (focusApplicantId) {
            return focusApplicantId;
        }

        return applications.find((app) => app.registration_status === 'pending')?.id ?? applications[0]?.id ?? null;
    }, [applications, focusApplicantId]);

    const [openId, setOpenId] = useState(defaultOpenId);

    useEffect(() => {
        setOpenId(defaultOpenId);
    }, [defaultOpenId]);

    useEffect(() => {
        setNotificationEmails((current) => {
            const next = { ...current };

            for (const app of applications) {
                if (next[app.id] === undefined) {
                    next[app.id] = typeof app.notification_email === 'string' ? app.notification_email : '';
                }
            }

            return next;
        });
    }, [applications]);

    const setNote = (id, value) => setNotes((current) => ({ ...current, [id]: value }));
    const setLoginEmail = (id, value) => setLoginEmails((current) => ({ ...current, [id]: value }));
    const setNotificationEmail = (id, value) =>
        setNotificationEmails((current) => ({ ...current, [id]: value }));

    const toggle = (id) => {
        setOpenId((current) => (current === id ? null : id));
    };

    return (
        <AppLayout title="Student applicants">
            <PageHeader
                title="Student applications"
                description="Inbox of submitted student registration forms. Expand a row for the full record, then Approve or Reject. System → Audit logs only shows the activity trail."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <ExportToolbar resource="student-applications" />
                        {pendingCount > 0 ? (
                            <Badge variant="gold">{pendingCount} waiting for review</Badge>
                        ) : null}
                    </div>
                }
            />

            {flash?.temp_password || flash?.login_email ? (
                <div className="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-950 shadow-sm">
                    <p className="font-semibold">Portal credentials — copy for WhatsApp (shown only once)</p>
                    {flash?.login_email ? (
                        <p className="mt-2">
                            <span className="font-medium">Login email:</span>{' '}
                            <span className="font-mono tracking-wide">{flash.login_email}</span>
                        </p>
                    ) : null}
                    {flash?.temp_password ? (
                        <p className="mt-1">
                            <span className="font-medium">Temporary password:</span>{' '}
                            <span className="font-mono tracking-wide">{flash.temp_password}</span>
                        </p>
                    ) : null}
                    <p className="mt-2 text-amber-900/80">
                        A welcome email was also sent. Use these credentials as a WhatsApp backup — the student must
                        choose a new password after first login.
                    </p>
                </div>
            ) : null}

            {pendingCount > 0 && (
                <div className="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <span className="font-semibold">{pendingCount} student{pendingCount === 1 ? '' : 's'} waiting.</span>{' '}
                    Open a card below, read their details, enter a login email, then Approve or Reject.
                </div>
            )}

            <Panel>
                <PanelHeader title="All applications" count={applications.length} />
                {applications.length === 0 ? (
                    <EmptyState
                        title="No applications yet"
                        description="When someone applies at the student signup page, they will show up here for you to review."
                    />
                ) : (
                    <ul className="space-y-3">
                        {applications.map((app) => {
                            const isOpen = openId === app.id;
                            const isPending = app.registration_status === 'pending';
                            const dateLabel = applicationDateLabel(app);

                            return (
                                <li
                                    key={app.id}
                                    className={`overflow-hidden rounded-2xl border transition ${
                                        isOpen
                                            ? 'border-sky-300 ring-2 ring-sky-400/20'
                                            : isPending
                                              ? 'border-amber-200 bg-amber-50/40'
                                              : 'border-slate-200'
                                    }`}
                                >
                                    <button
                                        type="button"
                                        onClick={() => toggle(app.id)}
                                        className="flex w-full items-start justify-between gap-3 px-4 py-4 text-left sm:px-5"
                                        aria-expanded={isOpen}
                                    >
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-semibold text-slate-900">{app.name}</span>
                                                <Badge variant={statusVariant[app.registration_status] || 'slate'}>
                                                    {statusLabel[app.registration_status] || app.registration_status}
                                                </Badge>
                                                {app.duplicate_hint ? (
                                                    <Badge
                                                        variant={
                                                            app.duplicate_hint.reason === 'email' ||
                                                            app.duplicate_hint.same_name
                                                                ? 'rose'
                                                                : 'gold'
                                                        }
                                                    >
                                                        {app.duplicate_hint.reason === 'email'
                                                            ? 'Likely duplicate · same email'
                                                            : app.duplicate_hint.same_name
                                                              ? 'Likely duplicate · same parent WhatsApp'
                                                              : 'Possible duplicate · same parent WhatsApp'}
                                                    </Badge>
                                                ) : null}
                                            </div>
                                            <div className="mt-1 text-sm text-slate-500">
                                                {app.parent_whatsapp
                                                    ? `Parent WhatsApp: ${app.parent_whatsapp}`
                                                    : app.is_provisional_email
                                                      ? 'Login email assigned on approval'
                                                      : app.email}
                                            </div>
                                            {(app.programme || app.class_level) && (
                                                <p className="mt-2 line-clamp-1 text-sm text-slate-600">
                                                    {[app.programme, app.class_level].filter(Boolean).join(' · ')}
                                                </p>
                                            )}
                                            <div className="mt-2 text-xs font-medium text-sky-700">
                                                {isOpen ? 'Hide details ▲' : 'View full application ▼'}
                                            </div>
                                        </div>
                                        {dateLabel ? (
                                            <div className="shrink-0 text-right text-xs text-slate-400">{dateLabel}</div>
                                        ) : null}
                                    </button>

                                    {isOpen && (
                                        <div className="space-y-5 border-t border-slate-200 bg-white px-4 py-5 sm:px-5">
                                            <div className="grid gap-4 @md:grid-cols-2">
                                                <Detail label="Student">{app.name}</Detail>
                                                <Detail label="Age">{app.age}</Detail>
                                                <Detail label="School / College">{app.school_name}</Detail>
                                                <Detail label="Country">{app.country}</Detail>
                                                <Detail label="City">{app.city}</Detail>
                                                <Detail label="Curriculum / Programme">
                                                    {app.programme}
                                                    {app.curriculum_other ? ` (${app.curriculum_other})` : ''}
                                                </Detail>
                                                <Detail label="Class / Level">{app.class_level}</Detail>
                                            </div>

                                            <div>
                                                <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Subjects
                                                </div>
                                                <ChipList items={app.subjects} />
                                                {app.subjects_other ? (
                                                    <p className="mt-2 text-sm text-slate-600">
                                                        Other: {app.subjects_other}
                                                    </p>
                                                ) : null}
                                            </div>

                                            <div className="grid gap-4 @md:grid-cols-2">
                                                <Detail label="Parent / Guardian">{app.parent_name}</Detail>
                                                <Detail label="Parent WhatsApp">{app.parent_whatsapp}</Detail>
                                                <Detail label="Student WhatsApp">{app.student_whatsapp}</Detail>
                                                <Detail label="Alternate contact">{app.alternate_contact}</Detail>
                                            </div>

                                            <div>
                                                <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Academic support
                                                </div>
                                                <ChipList items={app.tuition_support_types} />
                                            </div>

                                            <div className="grid gap-4 @md:grid-cols-2">
                                                <Detail label="Preferred days & timing">{app.preferred_availability}</Detail>
                                                <Detail label="Time zone">{app.timezone}</Detail>
                                            </div>

                                            <Detail label="Additional requirements">{app.additional_requirements}</Detail>

                                            <div className="grid gap-4 @md:grid-cols-2">
                                                <Detail label="Portal login email">
                                                    {app.is_provisional_email
                                                        ? 'Assigned on approval'
                                                        : app.email || '—'}
                                                </Detail>
                                                <Detail label="Personal / notification email">
                                                    {app.notification_email || '—'}
                                                </Detail>
                                            </div>

                                            <div className="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-3">
                                                <label className="block space-y-1.5 text-sm">
                                                    <span className="font-medium text-slate-700">
                                                        Correct personal / notification email
                                                    </span>
                                                    <input
                                                        className={inputClass}
                                                        type="email"
                                                        placeholder="parent-or-student@gmail.com"
                                                        value={
                                                            notificationEmails[app.id] !== undefined
                                                                ? notificationEmails[app.id]
                                                                : app.notification_email || ''
                                                        }
                                                        onChange={(e) => setNotificationEmail(app.id, e.target.value)}
                                                    />
                                                    {errors?.notification_email ? (
                                                        <span className="text-sm text-rose-600">
                                                            {errors.notification_email}
                                                        </span>
                                                    ) : (
                                                        <span className="text-xs text-slate-500">
                                                            Used for welcome mail and other notifications. Does not
                                                            change portal login.
                                                        </span>
                                                    )}
                                                </label>
                                                <button
                                                    type="button"
                                                    className={secondaryButtonClass}
                                                    onClick={() =>
                                                        router.put(
                                                            `/admin/student-applications/${app.id}/notification-email`,
                                                            {
                                                                notification_email: (
                                                                    notificationEmails[app.id] || ''
                                                                ).trim(),
                                                            },
                                                            { preserveScroll: true },
                                                        )
                                                    }
                                                >
                                                    Save notification email
                                                </button>
                                            </div>

                                            {customFields.length > 0 && (
                                                <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                                    <div className="text-sm font-semibold text-slate-900">Extra details</div>
                                                    <dl className="mt-3 space-y-2">
                                                        {customFields.map((field) => (
                                                            <div key={field.id} className="text-sm">
                                                                <dt className="font-medium text-slate-600">{field.label}</dt>
                                                                <dd className="text-slate-800">
                                                                    {customFieldValues[app.id]?.[field.name] || '—'}
                                                                </dd>
                                                            </div>
                                                        ))}
                                                    </dl>
                                                </div>
                                            )}

                                            {app.registration_notes && (
                                                <div className="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                                                    <span className="font-semibold text-slate-800">Review notes: </span>
                                                    {app.registration_notes}
                                                </div>
                                            )}

                                            {isPending ? (
                                                <div className="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-4">
                                                    <label className="block space-y-1.5 text-sm">
                                                        <span className="font-medium text-slate-700">
                                                            Portal login email
                                                        </span>
                                                        <input
                                                            className={inputClass}
                                                            type="email"
                                                            placeholder="student@nmftutors.com"
                                                            value={
                                                                loginEmails[app.id] !== undefined
                                                                    ? loginEmails[app.id]
                                                                    : !app.is_provisional_email
                                                                      ? app.email || ''
                                                                      : ''
                                                            }
                                                            onChange={(e) => setLoginEmail(app.id, e.target.value)}
                                                            required={app.is_provisional_email}
                                                        />
                                                        {errors?.login_email ? (
                                                            <span className="text-sm text-rose-600">{errors.login_email}</span>
                                                        ) : (
                                                            <span className="text-xs text-slate-500">
                                                                {app.is_provisional_email
                                                                    ? 'Required for approval. Share with the parent on WhatsApp along with the temporary password.'
                                                                    : 'Use a brand portal login if you want. Welcome mail and other notifications stay on their personal email.'}
                                                            </span>
                                                        )}
                                                    </label>
                                                    <label className="block space-y-1.5 text-sm">
                                                        <span className="font-medium text-slate-700">
                                                            Optional note (saved with your decision)
                                                        </span>
                                                        <textarea
                                                            className={inputClass}
                                                            rows={3}
                                                            placeholder="Example: Strong profile — approved for Grade 10 maths."
                                                            value={notes[app.id] || ''}
                                                            onChange={(e) => setNote(app.id, e.target.value)}
                                                        />
                                                    </label>
                                                    <div className="flex flex-col gap-2 sm:flex-row">
                                                        <button
                                                            type="button"
                                                            className={`${buttonClass} sm:flex-1`}
                                                            onClick={() =>
                                                                router.post(`/admin/student-applications/${app.id}/approve`, {
                                                                    login_email: loginEmails[app.id] || '',
                                                                    registration_notes: notes[app.id] || null,
                                                                })
                                                            }
                                                        >
                                                            Approve this student
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className={`${secondaryButtonClass} border-rose-200 text-rose-700 hover:bg-rose-50 sm:flex-1`}
                                                            onClick={async () => {
                                                                const ok = await confirmDialog({
                                                                    title: `Reject ${app.name}?`,
                                                                    message: 'They will not be able to sign in as a student.',
                                                                    confirmLabel: 'Reject application',
                                                                    cancelLabel: 'Keep pending',
                                                                    tone: 'danger',
                                                                });
                                                                if (ok) {
                                                                    router.post(`/admin/student-applications/${app.id}/reject`, {
                                                                        registration_notes: notes[app.id] || null,
                                                                    });
                                                                }
                                                            }}
                                                        >
                                                            Reject application
                                                        </button>
                                                    </div>
                                                </div>
                                            ) : (
                                                <p className="text-sm text-slate-500">
                                                    This application has already been {app.registration_status}.
                                                </p>
                                            )}
                                        </div>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
