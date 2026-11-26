import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import ExportToolbar from '../../Components/ExportToolbar';
import { Badge, EmptyState, Field, PageHeader, Panel, PanelHeader, buttonClass, inputClass } from '../../Components/ui';

const statusVariant = {
    new: 'gold',
    in_progress: 'sky',
    closed: 'slate',
};

export default function EnrollmentRequests({ requests = [] }) {
    const [drafts, setDrafts] = useState({});

    const draftFor = (item) =>
        drafts[item.id] ?? {
            status: item.status,
            admin_notes: item.admin_notes || '',
        };

    return (
        <AppLayout title="Enrollment requests">
            <PageHeader
                title="Enrollment requests"
                description="Public tutor showcase and enrollment inquiries."
                actions={<ExportToolbar resource="enrollments" />}
            />

            <Panel>
                <PanelHeader title="Requests" count={requests.length} />
                {requests.length === 0 ? (
                    <EmptyState title="No enrollment requests" description="Requests from /tutors will appear here." />
                ) : (
                    <ul className="space-y-4">
                        {requests.map((item) => {
                            const draft = draftFor(item);
                            return (
                                <li key={item.id} className="rounded-xl border border-slate-200 p-4">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <div className="font-semibold text-slate-900">{item.student_name}</div>
                                            <div className="mt-1 text-sm text-slate-500">
                                                {item.email}
                                                {item.phone ? ` · ${item.phone}` : ''}
                                            </div>
                                            <div className="mt-2 text-sm text-slate-600">
                                                Tutor: {item.teacher?.name || 'Any / admin match'}
                                                {item.preferred_subject ? ` · ${item.preferred_subject}` : ''}
                                            </div>
                                            {item.message && <p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{item.message}</p>}
                                            <div className="mt-3">
                                                <Badge variant={statusVariant[item.status] || 'slate'}>{item.status}</Badge>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="mt-4 grid gap-3 sm:grid-cols-[160px_1fr_auto]">
                                        <Field label="Status">
                                            <select
                                                className={inputClass}
                                                value={draft.status}
                                                onChange={(e) =>
                                                    setDrafts((current) => ({
                                                        ...current,
                                                        [item.id]: { ...draft, status: e.target.value },
                                                    }))
                                                }
                                            >
                                                <option value="new">New</option>
                                                <option value="in_progress">In progress</option>
                                                <option value="closed">Closed</option>
                                            </select>
                                        </Field>
                                        <Field label="Admin notes">
                                            <input
                                                className={inputClass}
                                                value={draft.admin_notes}
                                                onChange={(e) =>
                                                    setDrafts((current) => ({
                                                        ...current,
                                                        [item.id]: { ...draft, admin_notes: e.target.value },
                                                    }))
                                                }
                                            />
                                        </Field>
                                        <div className="flex items-end">
                                            <button
                                                type="button"
                                                className={buttonClass}
                                                onClick={() =>
                                                    router.put(`/admin/enrollment-requests/${item.id}`, {
                                                        status: draft.status,
                                                        admin_notes: draft.admin_notes || null,
                                                    })
                                                }
                                            >
                                                Save
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
