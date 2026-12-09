import { Form, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { documentUploadHint } from '../../lib/uploadHints';
import {
    Badge,
    EmptyState,
    Field,
    MetaChip,
    PageHeader,
    Panel,
    PanelHeader,
    buttonClass,
    formatPortalDateTime,
    humanizeStatus,
    inputClass,
    secondaryButtonClass,
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';

function statusBadgeVariant(status) {
    if (status === 'published') {
        return 'emerald';
    }
    if (status === 'closed') {
        return 'rose';
    }
    return 'slate';
}

export default function Show({ assignment, submissions = [], mySubmission = null }) {
    const { uploadLimits } = usePage().props;
    const [feedbackDrafts, setFeedbackDrafts] = useState({});
    const stillNeedsFirstSubmit = assignment.can_submit && !mySubmission;
    const showDeadlineAlarm = Boolean(assignment.is_overdue);
    const isClosed = assignment.status === 'closed';

    return (
        <AppLayout title={assignment.title}>
            <PageHeader
                title={assignment.title}
                description={assignment.course?.title || 'Assignment detail'}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {assignment.can_manage && assignment.status === 'published' && (
                            <button
                                type="button"
                                className={secondaryButtonClass}
                                onClick={async () => {
                                    const ok = await confirmDialog({
                                        title: 'Close submissions?',
                                        message: 'Students will no longer be able to submit or update their work. You can reopen later if needed.',
                                        confirmLabel: 'Close submissions',
                                        cancelLabel: 'Keep open',
                                        tone: 'caution',
                                    });
                                    if (ok) {
                                        router.post(`/assignments/${assignment.id}/close`);
                                    }
                                }}
                            >
                                Close submissions
                            </button>
                        )}
                        {assignment.can_manage && isClosed && (
                            <button
                                type="button"
                                className={secondaryButtonClass}
                                onClick={() => router.post(`/assignments/${assignment.id}/reopen`)}
                            >
                                Reopen submissions
                            </button>
                        )}
                        <Link href="/assignments" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                            ← All assignments
                        </Link>
                    </div>
                }
            />

            <div className="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                <Panel>
                    <PanelHeader
                        title="Instructions"
                        action={
                            <div className="flex flex-wrap gap-2">
                                <Badge variant={statusBadgeVariant(assignment.status)}>
                                    {humanizeStatus(assignment.status)}
                                </Badge>
                                {showDeadlineAlarm && <Badge variant="rose">Overdue</Badge>}
                            </div>
                        }
                    />
                    {assignment.instructions ? (
                        <p className="mt-1 whitespace-pre-wrap text-sm leading-relaxed text-slate-700">
                            {assignment.instructions}
                        </p>
                    ) : (
                        <p className="mt-1 text-sm text-slate-500">No instructions provided.</p>
                    )}
                    <div className="mt-4 flex flex-wrap gap-2">
                        {assignment.due_at && (
                            <MetaChip
                                label="Due"
                                value={`${formatPortalDateTime(assignment.due_at)}${showDeadlineAlarm ? ' · passed' : ''}`}
                                tone={showDeadlineAlarm ? 'danger' : 'default'}
                            />
                        )}
                        {assignment.teacher?.name && <MetaChip label="Assigned by" value={assignment.teacher.name} />}
                        {assignment.assigned_to_label && (
                            <MetaChip label="Assigned to" value={assignment.assigned_to_label} />
                        )}
                        {assignment.class_session?.label && (
                            <MetaChip label="Session" value={assignment.class_session.label} />
                        )}
                    </div>
                    {assignment.attachment_url && (
                        <a
                            href={assignment.attachment_url}
                            target="_blank"
                            rel="noreferrer"
                            className="mt-4 inline-flex text-sm font-semibold text-sky-700 hover:text-sky-800"
                        >
                            Download attachment ({assignment.original_filename || 'file'})
                        </a>
                    )}
                </Panel>

                <div className="space-y-6">
                    {isClosed && !assignment.can_manage && (
                        <Panel>
                            <p className="text-sm text-slate-600">
                                This assignment is closed. Submissions are locked — you can still view your work and any teacher feedback.
                            </p>
                        </Panel>
                    )}

                    {assignment.can_submit && (
                        <Panel>
                            <PanelHeader title={mySubmission ? 'Update submission' : 'Submit work'} />
                            {stillNeedsFirstSubmit && assignment.is_past_due && (
                                <p className="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950">
                                    The deadline has passed. You can still submit — it will be marked late.
                                </p>
                            )}
                            <Form
                                action={`/assignments/${assignment.id}/submit`}
                                method="post"
                                encType="multipart/form-data"
                                className="space-y-4"
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                onError={() => queueMicrotask(focusFirstFieldError)}
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Notes" error={errors.notes}>
                                            <textarea className={inputClass} name="notes" rows={4} defaultValue="" />
                                        </Field>
                                        <Field label="File (optional)" error={errors.file}>
                                            <input className={inputClass} type="file" name="file" />
                                            <p className="mt-1 text-xs text-slate-500">{documentUploadHint(uploadLimits)}</p>
                                        </Field>
                                        <button className={buttonClass} disabled={processing}>
                                            {processing ? 'Saving…' : mySubmission ? 'Update submission' : 'Submit'}
                                        </button>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    )}

                    {mySubmission && (
                        <Panel>
                            <PanelHeader
                                title="Your submission"
                                action={
                                    <div className="flex flex-wrap gap-2">
                                        <Badge variant="sky">{humanizeStatus(mySubmission.status)}</Badge>
                                        {mySubmission.is_late && <Badge variant="rose">Late</Badge>}
                                    </div>
                                }
                            />
                            {mySubmission.notes && <p className="whitespace-pre-wrap text-sm text-slate-700">{mySubmission.notes}</p>}
                            {mySubmission.file_url && (
                                <a href={mySubmission.file_url} target="_blank" rel="noreferrer" className="mt-3 inline-block text-sm font-semibold text-sky-700">
                                    {mySubmission.original_filename || 'Download file'}
                                </a>
                            )}
                            {mySubmission.feedback && (
                                <div className="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                                    <div className="font-semibold">Teacher feedback</div>
                                    <p className="mt-1 whitespace-pre-wrap">{mySubmission.feedback}</p>
                                </div>
                            )}
                        </Panel>
                    )}

                    {assignment.can_manage && (
                        <Panel>
                            <PanelHeader
                                title="Submissions"
                                count={submissions.length}
                                description={isClosed ? 'Closed — students cannot change their work.' : 'Open — students can still update submissions.'}
                            />
                            {submissions.length === 0 ? (
                                <EmptyState title="No submissions yet" />
                            ) : (
                                <ul className="space-y-4">
                                    {submissions.map((item) => (
                                        <li key={item.id} className="rounded-xl border border-slate-200 p-4">
                                            <div className="flex flex-wrap items-start justify-between gap-2">
                                                <div>
                                                    <div className="font-semibold text-slate-900">{item.student?.name}</div>
                                                    <div className="text-xs text-slate-500">{item.student?.email}</div>
                                                </div>
                                                <div className="flex flex-wrap gap-2">
                                                    <Badge variant={item.status === 'returned' ? 'gold' : 'sky'}>
                                                        {humanizeStatus(item.status)}
                                                    </Badge>
                                                    {item.is_late && <Badge variant="rose">Late</Badge>}
                                                </div>
                                            </div>
                                            {item.notes && <p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{item.notes}</p>}
                                            {item.file_url && (
                                                <a href={item.file_url} target="_blank" rel="noreferrer" className="mt-2 inline-block text-xs font-semibold text-sky-700">
                                                    {item.original_filename || 'Download'}
                                                </a>
                                            )}
                                            {item.feedback && (
                                                <div className="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                                    <span className="font-semibold">Feedback: </span>
                                                    {item.feedback}
                                                </div>
                                            )}
                                            <Form
                                                action={`/assignments/${assignment.id}/submissions/${item.id}/feedback`}
                                                method="post"
                                                className="mt-3 space-y-2"
                                                options={{ preserveScroll: true }}
                                                onSuccess={() =>
                                                    setFeedbackDrafts((current) => ({
                                                        ...current,
                                                        [item.id]: '',
                                                    }))
                                                }
                                            >
                                                {({ processing }) => (
                                                    <>
                                                        <textarea
                                                            className={inputClass}
                                                            name="feedback"
                                                            rows={2}
                                                            placeholder="Write feedback…"
                                                            value={feedbackDrafts[item.id] ?? ''}
                                                            onChange={(e) =>
                                                                setFeedbackDrafts((current) => ({
                                                                    ...current,
                                                                    [item.id]: e.target.value,
                                                                }))
                                                            }
                                                        />
                                                        <button className={buttonClass} disabled={processing}>
                                                            {processing ? 'Saving…' : 'Save feedback'}
                                                        </button>
                                                    </>
                                                )}
                                            </Form>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Panel>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
