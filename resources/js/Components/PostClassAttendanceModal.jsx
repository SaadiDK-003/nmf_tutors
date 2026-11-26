import { router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import { lockBodyScroll } from '../lib/scrollLock';
import { buttonClass, secondaryButtonClass } from './ui';

const ATTENDANCE_PROMPT_PROPS = ['pendingAttendanceSession', 'attendancePromptCheckAt'];

function reloadAttendancePromptProps() {
    router.reload({ only: ATTENDANCE_PROMPT_PROPS });
}

export default function PostClassAttendanceModal() {
    const { pendingAttendanceSession, attendancePromptCheckAt } = usePage().props;
    const session = pendingAttendanceSession || null;

    const initialRows = useMemo(
        () =>
            (session?.students || []).map((student) => ({
                student_id: student.id,
                name: student.name,
                status: student.suggested_status === 'present' || student.joined ? 'present' : 'absent',
                joined: Boolean(student.joined),
                join_hint: student.join_hint || '',
            })),
        [session],
    );

    const [rows, setRows] = useState(initialRows);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setRows(initialRows);
    }, [initialRows]);

    useEffect(() => {
        if (session || !attendancePromptCheckAt) {
            return undefined;
        }

        const endsAtMs = new Date(attendancePromptCheckAt).getTime();
        if (Number.isNaN(endsAtMs)) {
            return undefined;
        }

        const delay = endsAtMs + 1000 - Date.now();
        let timer;

        if (delay > 0) {
            timer = window.setTimeout(reloadAttendancePromptProps, delay);
        }

        const onVisible = () => {
            if (document.visibilityState === 'visible') {
                reloadAttendancePromptProps();
            }
        };

        document.addEventListener('visibilitychange', onVisible);

        return () => {
            if (timer) {
                window.clearTimeout(timer);
            }
            document.removeEventListener('visibilitychange', onVisible);
        };
    }, [session, attendancePromptCheckAt]);

    const dismiss = () => {
        if (!session || saving) {
            return;
        }

        router.post(`/progress/${session.id}/attendance-prompt/dismiss`, {}, { preserveScroll: true });
    };

    useEffect(() => {
        if (!session) {
            return undefined;
        }

        const unlockScroll = lockBodyScroll();
        const onKey = (event) => {
            if (event.key === 'Escape') {
                dismiss();
            }
        };

        window.addEventListener('keydown', onKey);

        return () => {
            unlockScroll();
            window.removeEventListener('keydown', onKey);
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps -- dismiss when session/saving changes
    }, [session, saving]);

    if (!session || typeof document === 'undefined') {
        return null;
    }

    const setStatus = (studentId, status) => {
        setRows((current) =>
            current.map((row) => (row.student_id === studentId ? { ...row, status } : row)),
        );
    };

    const submit = () => {
        setSaving(true);
        router.post(
            `/progress/${session.id}/attendance`,
            {
                attendances: rows.map(({ student_id, status }) => ({ student_id, status })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const courseLabel = session.course?.title || session.title;

    return createPortal(
        <div className="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="presentation">
            <button
                type="button"
                className="absolute inset-0 bg-slate-950/45 backdrop-blur-[2px]"
                aria-label="Dismiss attendance prompt"
                onClick={() => {
                    if (!saving) {
                        dismiss();
                    }
                }}
            />
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="post-class-attendance-title"
                className="relative z-10 flex max-h-[min(90vh,40rem)] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-[0_28px_80px_-28px_rgba(15,23,42,0.55)]"
            >
                <div className="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <p className="text-xs font-semibold uppercase tracking-wide text-sky-700">Class ended</p>
                    <h2 id="post-class-attendance-title" className="mt-1 text-lg font-semibold tracking-tight text-slate-900">
                        Who attended?
                    </h2>
                    <p className="mt-1 text-sm text-slate-600">
                        {courseLabel}
                        {session.title && session.title !== courseLabel ? ` · ${session.title}` : ''}
                    </p>
                    <p className="mt-2 text-xs text-slate-500">
                        Pre-filled from portal Join Meet: joined students are Present; everyone else starts as
                        Absent. Change a mark only if something needs correcting, then submit.
                    </p>
                </div>

                <ul className="min-h-0 flex-1 space-y-2 overflow-y-auto px-5 py-4 sm:px-6">
                    {rows.map((row) => (
                        <li
                            key={row.student_id}
                            className={`flex flex-wrap items-center justify-between gap-3 rounded-xl border px-3 py-2.5 ${
                                row.status === 'absent'
                                    ? 'border-rose-200/80 bg-rose-50/70'
                                    : 'border-emerald-200/80 bg-emerald-50/50'
                            }`}
                        >
                            <div className="min-w-0">
                                <span className="text-sm font-medium text-slate-900">{row.name}</span>
                                {row.join_hint ? (
                                    <p className="mt-0.5 text-[11px] text-slate-500">{row.join_hint}</p>
                                ) : null}
                            </div>
                            <div className="flex gap-1.5">
                                <button
                                    type="button"
                                    className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                                        row.status === 'present'
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50'
                                    }`}
                                    onClick={() => setStatus(row.student_id, 'present')}
                                    disabled={saving}
                                >
                                    Present
                                </button>
                                <button
                                    type="button"
                                    className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                                        row.status === 'absent'
                                            ? 'bg-rose-600 text-white'
                                            : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50'
                                    }`}
                                    onClick={() => setStatus(row.student_id, 'absent')}
                                    disabled={saving}
                                >
                                    Absent
                                </button>
                            </div>
                        </li>
                    ))}
                </ul>

                <div className="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-4 sm:px-6">
                    <button type="button" className={secondaryButtonClass} onClick={dismiss} disabled={saving}>
                        Later
                    </button>
                    <button type="button" className={buttonClass} onClick={submit} disabled={saving || rows.length === 0}>
                        {saving ? 'Saving…' : 'Submit attendance'}
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}
