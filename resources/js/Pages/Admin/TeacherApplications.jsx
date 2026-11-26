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

export default function TeacherApplications({
    applications = [],
    customFieldValues = {},
    customFields = [],
    pendingCount = 0,
    focusApplicantId = null,
}) {
    const { flash, errors } = usePage().props;
    const [notes, setNotes] = useState({});
    const [noteErrors, setNoteErrors] = useState({});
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

    const setNote = (id, value) => {
        setNotes((current) => ({ ...current, [id]: value }));
        setNoteErrors((current) => {
            if (!current[id]) {
                return current;
            }

            const next = { ...current };
            delete next[id];
            return next;
        });
    };

    const toggle = (id) => {
        setOpenId((current) => (current === id ? null : id));
    };

    return (
        <AppLayout title="Teacher applicants">
            <PageHeader
                title="Teacher applications"
                description="Inbox of submitted teacher registration forms. Expand a row for the full record, then Approve or Reject. System → Audit logs only shows the activity trail."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <ExportToolbar resource="teacher-applications" />
                        {pendingCount > 0 ? (
                            <Badge variant="gold">{pendingCount} waiting for review</Badge>
                        ) : null}
                    </div>
                }
            />

            {flash?.temp_password || flash?.login_email ? (
                <div className="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-950 shadow-sm">
                    <p className="font-semibold">Portal credentials — copy for WhatsApp backup (shown only once)</p>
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
                        A welcome email was also sent. The teacher must choose a new password after first login.
                    </p>
                </div>
            ) : null}

            {pendingCount > 0 && (
                <div className="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <span className="font-semibold">{pendingCount} teacher{pendingCount === 1 ? '' : 's'} waiting.</span>{' '}
                    Open a card below, read their details, then use Approve or Reject.
                </div>
            )}

            <Panel>
                <PanelHeader title="All applications" count={applications.length} />
                {applications.length === 0 ? (
                    <EmptyState
                        title="No applications yet"
                        description="When someone applies at the teacher signup page, they will show up here for you to review."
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
                                            </div>
                                            <div className="mt-1 text-sm text-slate-500">{app.email}</div>
                                            {Array.isArray(app.subjects) && app.subjects.length > 0 && (
                                                <p className="mt-2 line-clamp-1 text-sm text-slate-600">
                                                    {app.subjects.join(', ')}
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
                                            <div className="grid gap-4 sm:grid-cols-[auto_1fr]">
                                                {app.profile_photo_url ? (
                                                    <img
                                                        src={app.profile_photo_url}
                                                        alt=""
                                                        className="size-20 rounded-xl object-cover ring-1 ring-slate-200"
                                                    />
                                                ) : null}
                                                <div className="space-y-2 text-sm text-slate-700">
                                                    <p>
                                                        <span className="font-medium text-slate-500">Mobile:</span>{' '}
                                                        {app.phone || '—'}
                                                    </p>
                                                    <p>
                                                        <span className="font-medium text-slate-500">Location:</span>{' '}
                                                        {[app.city, app.country].filter(Boolean).join(', ') || '—'}
                                                    </p>
                                                    <p>
                                                        <span className="font-medium text-slate-500">Degree:</span>{' '}
                                                        {app.degree_title || '—'}
                                                    </p>
                                                    {app.cv_url ? (
                                                        <a
                                                            href={app.cv_url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="inline-flex font-semibold text-sky-700 hover:text-sky-900"
                                                        >
                                                            Download CV
                                                        </a>
                                                    ) : null}
                                                </div>
                                            </div>

                                            {[
                                                ['Subjects they can teach', app.subjects, 'sky'],
                                                ['Highest academic qualification', app.qualifications, 'slate'],
                                                ['Curriculum expertise', app.curriculum_expertise, 'sky'],
                                                ['Grade / teaching level', app.teaching_levels, 'slate'],
                                            ].map(([label, items, tone]) => (
                                                <div key={label}>
                                                    <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                        {label}
                                                    </div>
                                                    <div className="mt-2 flex flex-wrap gap-2">
                                                        {(items ?? []).length > 0
                                                            ? items.map((item) => (
                                                                  <span
                                                                      key={`${label}-${item}`}
                                                                      className={
                                                                          tone === 'sky'
                                                                              ? 'rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800'
                                                                              : 'rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700'
                                                                      }
                                                                  >
                                                                      {item}
                                                                  </span>
                                                              ))
                                                            : <span className="text-sm text-slate-500">—</span>}
                                                    </div>
                                                </div>
                                            ))}

                                            {[
                                                ['Experience', app.experience],
                                                ['Availability', app.availability],
                                                ['Preferred payment', app.payment],
                                                ['Agreements', app.agreements_accepted ? 'All three agreements accepted' : 'Incomplete'],
                                            ].map(([label, value]) => (
                                                <div key={label}>
                                                    <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                        {label}
                                                    </div>
                                                    <p className="mt-1 whitespace-pre-wrap text-sm leading-relaxed text-slate-700">
                                                        {value || '—'}
                                                    </p>
                                                </div>
                                            ))}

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
                                                <div className="rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                                                    <label className="block space-y-1.5 text-sm">
                                                        <span className="font-medium text-slate-700">Decision note</span>
                                                        <textarea
                                                            className={inputClass}
                                                            rows={3}
                                                            placeholder="Example: Strong profile — approved for Tajweed classes. For reject: share a clear reason for the applicant."
                                                            value={notes[app.id] || ''}
                                                            onChange={(e) => setNote(app.id, e.target.value)}
                                                        />
                                                        {noteErrors[app.id] || errors?.registration_notes ? (
                                                            <span className="text-sm text-rose-600">
                                                                {noteErrors[app.id] || errors.registration_notes}
                                                            </span>
                                                        ) : (
                                                            <span className="text-xs text-slate-500">
                                                                Required when rejecting (emailed to the teacher). Optional when approving.
                                                            </span>
                                                        )}
                                                    </label>
                                                    <div className="mt-4 flex flex-col gap-2 sm:flex-row">
                                                        <button
                                                            type="button"
                                                            className={`${buttonClass} sm:flex-1`}
                                                            onClick={() =>
                                                                router.post(`/admin/teacher-applications/${app.id}/approve`, {
                                                                    registration_notes: notes[app.id]?.trim() || null,
                                                                })
                                                            }
                                                        >
                                                            Approve this teacher
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className={`${secondaryButtonClass} border-rose-200 text-rose-700 hover:bg-rose-50 sm:flex-1`}
                                                            onClick={async () => {
                                                                const reason = (notes[app.id] || '').trim();
                                                                if (reason.length < 10) {
                                                                    setNoteErrors((current) => ({
                                                                        ...current,
                                                                        [app.id]:
                                                                            'Enter a rejection reason (at least 10 characters) so we can email the teacher.',
                                                                    }));
                                                                    return;
                                                                }

                                                                const ok = await confirmDialog({
                                                                    title: `Reject ${app.name}?`,
                                                                    message:
                                                                        'They will not be able to sign in as a teacher. We will email them your reason.',
                                                                    confirmLabel: 'Reject application',
                                                                    cancelLabel: 'Keep pending',
                                                                    tone: 'danger',
                                                                });
                                                                if (ok) {
                                                                    router.post(`/admin/teacher-applications/${app.id}/reject`, {
                                                                        registration_notes: reason,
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
