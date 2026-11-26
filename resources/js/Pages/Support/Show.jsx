import { Form, Link, usePoll } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { Badge, Field, PageHeader, Panel, PanelHeader, buttonClass, humanizeStatus, inputClass } from '../../Components/ui';

const statusVariant = {
    open: 'gold',
    in_progress: 'sky',
    resolved: 'emerald',
};

function messageMeta(message) {
    const role = message.user?.role;
    const isInternal = Boolean(message.is_internal);
    const isStaff = role === 'admin';
    const isTutor = role === 'teacher';

    if (isInternal) {
        return {
            align: 'staff',
            shell: 'border-amber-300 bg-amber-50',
            accent: 'border-l-4 border-l-amber-500',
            badgeVariant: 'gold',
            badgeLabel: 'Internal',
            nameClass: 'text-amber-950',
        };
    }

    if (isStaff) {
        return {
            align: 'staff',
            shell: 'border-sky-200 bg-sky-50',
            accent: 'border-l-4 border-l-sky-500',
            badgeVariant: 'sky',
            badgeLabel: 'Support',
            nameClass: 'text-sky-950',
        };
    }

    if (isTutor) {
        return {
            align: 'tutor',
            shell: 'border-slate-200 bg-white',
            accent: 'border-l-4 border-l-slate-400',
            badgeVariant: 'slate',
            badgeLabel: 'Tutor',
            nameClass: 'text-slate-900',
        };
    }

    return {
        align: 'tutor',
        shell: 'border-slate-200 bg-slate-50',
        accent: 'border-l-4 border-l-slate-300',
        badgeVariant: 'slate',
        badgeLabel: 'User',
        nameClass: 'text-slate-800',
    };
}

export default function Show({ ticket, messages = [], isAdmin = false, canReply = true }) {
    const threadRef = useRef(null);
    const messageCount = messages.length;

    usePoll(
        3000,
        {
            only: ['ticket', 'messages'],
            preserveScroll: true,
        },
        {
            keepAlive: true,
        },
    );

    useEffect(() => {
        const thread = threadRef.current;

        if (!thread) {
            return;
        }

        thread.scrollTop = thread.scrollHeight;
    }, [messageCount]);

    return (
        <AppLayout title={`Ticket #${ticket.id}`}>
            <PageHeader
                title={`#${ticket.id} · ${ticket.subject}`}
                description={ticket.teacher?.name || 'Support ticket'}
                actions={
                    <Link href="/support" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                        ← All tickets
                    </Link>
                }
            />

            <div className="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                <Panel>
                    <PanelHeader
                        title="Conversation"
                        description="Live — new replies appear automatically"
                        action={<Badge variant={statusVariant[ticket.status] || 'slate'}>{humanizeStatus(ticket.status.replace('_', ' '))}</Badge>}
                    />
                    <div
                        ref={threadRef}
                        className="max-h-[28rem] space-y-3 overflow-y-auto overscroll-contain pr-1"
                    >
                        {messages.map((message, index) => {
                            const isOriginal =
                                index === 0 &&
                                !message.is_internal &&
                                message.body?.trim() === ticket.description?.trim();
                            const meta = messageMeta(message);
                            const fromStaff = meta.align === 'staff';

                            return (
                                <div
                                    key={message.id}
                                    className={`flex ${fromStaff ? 'justify-end' : 'justify-start'}`}
                                >
                                    <div
                                        className={`w-full max-w-[92%] rounded-xl border px-4 py-3 text-sm shadow-sm sm:max-w-[85%] ${meta.shell} ${meta.accent}`}
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                            <span className={`flex flex-wrap items-center gap-2 font-semibold ${meta.nameClass}`}>
                                                <Badge variant={meta.badgeVariant}>{meta.badgeLabel}</Badge>
                                                <span>
                                                    {isOriginal ? 'Original request · ' : ''}
                                                    {message.user?.name || 'Unknown'}
                                                </span>
                                            </span>
                                            <span className="tabular-nums">
                                                {message.created_at ? new Date(message.created_at).toLocaleString() : ''}
                                            </span>
                                        </div>
                                        <p className="mt-2 whitespace-pre-wrap text-slate-700">{message.body}</p>
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    {canReply ? (
                        <Form
                            action={`/support/${ticket.id}/messages`}
                            method="post"
                            className="mt-5 space-y-3"
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            onError={() => queueMicrotask(focusFirstFieldError)}
                        >
                            {({ errors, processing }) => (
                                <>
                                    <Field label="Reply" error={errors.body}>
                                        <textarea className={inputClass} name="body" rows={4} required />
                                    </Field>
                                    {isAdmin && (
                                        <label className="flex items-center gap-2 text-sm text-slate-600">
                                            <input type="checkbox" name="is_internal" value="1" />
                                            Internal note (hidden from tutor)
                                        </label>
                                    )}
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Sending…' : 'Send reply'}
                                    </button>
                                </>
                            )}
                        </Form>
                    ) : (
                        <p className="mt-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            This ticket is resolved. Replies are locked until support reopens it.
                        </p>
                    )}
                </Panel>

                <Panel>
                    <PanelHeader title="Ticket details" />
                    <dl className="space-y-3 text-sm">
                        <div>
                            <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Tutor</dt>
                            <dd className="mt-1 text-slate-800">{ticket.teacher?.name}</dd>
                            <dd className="text-slate-500">{ticket.teacher?.email}</dd>
                        </div>
                        <div>
                            <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Created</dt>
                            <dd className="mt-1 text-slate-700">{ticket.created_at ? new Date(ticket.created_at).toLocaleString() : '—'}</dd>
                        </div>
                        {ticket.assigned_admin?.name && (
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wide text-slate-400">Assigned admin</dt>
                                <dd className="mt-1 text-slate-700">{ticket.assigned_admin.name}</dd>
                            </div>
                        )}
                    </dl>

                    {isAdmin && (
                        <Form
                            action={`/support/${ticket.id}/status`}
                            method="put"
                            className="mt-6 space-y-3"
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <>
                                    <Field label="Status">
                                        <select className={inputClass} name="status" key={ticket.status} defaultValue={ticket.status}>
                                            <option value="open">Open</option>
                                            <option value="in_progress">In progress</option>
                                            <option value="resolved">Resolved</option>
                                        </select>
                                    </Field>
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Updating…' : 'Update status'}
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                </Panel>
            </div>
        </AppLayout>
    );
}
