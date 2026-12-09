import { Form, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import {
    Badge,
    EmptyState,
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    buttonClass,
    inputClass,
} from '../../Components/ui';

export default function Show({ session, students = [], recordings = [], canManage = false, canEditAttendance = false }) {
    const [rows, setRows] = useState(
        students.map((student) => ({
            student_id: student.id,
            status: student.status || 'present',
            notes: student.notes || '',
            name: student.name,
            email: student.email,
        })),
    );
    const [savingAttendance, setSavingAttendance] = useState(false);

    const updateRow = (studentId, key, value) => {
        setRows((current) => current.map((row) => (row.student_id === studentId ? { ...row, [key]: value } : row)));
    };

    const saveAttendance = () => {
        setSavingAttendance(true);
        router.post(
            `/progress/${session.id}/attendance`,
            {
                attendances: rows.map(({ student_id, status, notes }) => ({ student_id, status, notes })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingAttendance(false),
            },
        );
    };

    return (
        <AppLayout title={session.title}>
            <PageHeader
                title={session.title}
                description={session.course?.title || 'Session progress'}
                actions={
                    <Link href="/progress" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                        ← All sessions
                    </Link>
                }
            />

            <div className="grid gap-6 xl:grid-cols-2">
                <Panel>
                    <PanelHeader title="Lesson history" action={<Badge variant="slate">{session.status}</Badge>} />
                    {canManage ? (
                        <Form
                            action={`/progress/${session.id}`}
                            method="put"
                            className="space-y-4"
                            options={{ preserveScroll: true }}
                            onError={() => queueMicrotask(focusFirstFieldError)}
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field label="Topic covered" error={errors.topic_covered}>
                                        <input className={inputClass} name="topic_covered" defaultValue={session.topic_covered || ''} />
                                    </Field>
                                    <Field label="Lesson summary" error={errors.lesson_summary}>
                                        <textarea className={inputClass} name="lesson_summary" rows={4} defaultValue={session.lesson_summary || ''} />
                                    </Field>
                                    <Field label="Tutor feedback notes" error={errors.tutor_feedback}>
                                        <textarea className={inputClass} name="tutor_feedback" rows={4} defaultValue={session.tutor_feedback || ''} />
                                    </Field>
                                    <Field label="Session status" error={errors.status}>
                                        <select className={inputClass} name="status" defaultValue={session.status || 'scheduled'}>
                                            <option value="scheduled">Scheduled</option>
                                            <option value="completed">Completed</option>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                    </Field>
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Saving…' : 'Save progress'}
                                    </button>
                                </>
                            )}
                        </Form>
                    ) : (
                        <div className="space-y-4 text-sm text-slate-700">
                            <div>
                                <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">Topic</div>
                                <p className="mt-1">{session.topic_covered || '—'}</p>
                            </div>
                            <div>
                                <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">Summary</div>
                                <p className="mt-1 whitespace-pre-wrap">{session.lesson_summary || '—'}</p>
                            </div>
                            <div>
                                <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">Tutor notes</div>
                                <p className="mt-1 whitespace-pre-wrap">{session.tutor_feedback || '—'}</p>
                            </div>
                        </div>
                    )}
                </Panel>

                <Panel>
                    <PanelHeader title="Attendance" count={rows.length} />
                    {rows.length === 0 ? (
                        <EmptyState title="No students on this course" />
                    ) : canEditAttendance ? (
                        <div className="space-y-4">
                            <p className="text-xs text-slate-500">
                                Auto-filled from portal Join Meet. Admins can correct a mark here when needed.
                            </p>
                            {rows.map((row) => (
                                <div key={row.student_id} className="rounded-xl border border-slate-200 p-3">
                                    <div className="font-medium text-slate-900">{row.name}</div>
                                    <div className="text-xs text-slate-500">{row.email}</div>
                                    <div className="mt-3 grid gap-2 @md:grid-cols-2">
                                        <select
                                            className={inputClass}
                                            value={row.status}
                                            onChange={(e) => updateRow(row.student_id, 'status', e.target.value)}
                                        >
                                            <option value="present">Present</option>
                                            <option value="late">Late</option>
                                            <option value="absent">Absent</option>
                                            <option value="excused">Excused</option>
                                        </select>
                                        <input
                                            className={inputClass}
                                            placeholder="Note"
                                            value={row.notes}
                                            onChange={(e) => updateRow(row.student_id, 'notes', e.target.value)}
                                        />
                                    </div>
                                </div>
                            ))}
                            <button type="button" className={buttonClass} disabled={savingAttendance} onClick={saveAttendance}>
                                {savingAttendance ? 'Saving…' : 'Save attendance'}
                            </button>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {canManage ? (
                                <p className="text-xs text-slate-500">
                                    Attendance is automatic from portal Join Meet. After class ends, students who never
                                    joined are marked absent. Only admins can change marks.
                                </p>
                            ) : null}
                            <ul className="space-y-2">
                                {rows.map((row) => (
                                    <li
                                        key={row.student_id}
                                        className="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                    >
                                        <span>{row.name}</span>
                                        <Badge
                                            variant={
                                                row.status === 'present'
                                                    ? 'emerald'
                                                    : row.status === 'absent'
                                                      ? 'rose'
                                                      : 'slate'
                                            }
                                        >
                                            {row.status}
                                        </Badge>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </Panel>
            </div>

            <Panel className="mt-6">
                <PanelHeader title="Class recordings" count={recordings.length} />
                {recordings.length === 0 && !canManage ? (
                    <EmptyState title="No recordings yet" />
                ) : (
                    <div className="space-y-4">
                        {recordings.length > 0 && (
                            <ul className="space-y-2">
                                {recordings.map((recording) => (
                                    <li
                                        key={recording.id}
                                        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 px-3 py-2"
                                    >
                                        <div>
                                            <a
                                                href={recording.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="font-medium text-sky-700 hover:text-sky-800"
                                            >
                                                {recording.title}
                                            </a>
                                            <div className="text-xs text-slate-500">
                                                {recording.added_by?.name || 'Staff'}
                                                {recording.created_at
                                                    ? ` · ${new Date(recording.created_at).toLocaleString()}`
                                                    : ''}
                                            </div>
                                        </div>
                                        {canManage && (
                                            <RowAction
                                                tone="danger"
                                                onClick={() =>
                                                    router.delete(`/progress/${session.id}/recordings/${recording.id}`, {
                                                        preserveScroll: true,
                                                    })
                                                }
                                            >
                                                Remove
                                            </RowAction>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}

                        {canManage && (
                            <Form
                                action={`/progress/${session.id}/recordings`}
                                method="post"
                                className="grid gap-3 rounded-xl border border-dashed border-slate-200 p-4 sm:grid-cols-[1fr_1.4fr_auto]"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Title" error={errors.title}>
                                            <input className={inputClass} name="title" placeholder="Week 2 recording" required />
                                        </Field>
                                        <Field label="Recording URL" error={errors.url}>
                                            <input
                                                className={inputClass}
                                                name="url"
                                                type="url"
                                                placeholder="https://drive.google.com/..."
                                                required
                                            />
                                        </Field>
                                        <div className="flex items-end">
                                            <button className={buttonClass} disabled={processing}>
                                                {processing ? 'Saving…' : 'Add recording'}
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        )}
                    </div>
                )}
            </Panel>
        </AppLayout>
    );
}
