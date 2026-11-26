import { Form, Link } from '@inertiajs/react';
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
    secondaryButtonClass,
} from '../../Components/ui';

const statusVariant = {
    open: 'gold',
    in_progress: 'sky',
    resolved: 'emerald',
};

export default function Index({ tickets = [], canCreate = false, isAdmin = false }) {
    const [showForm, setShowForm] = useState(false);

    return (
        <AppLayout title="Support">
            <PageHeader
                title={isAdmin ? 'Tutor support tickets' : 'Support'}
                description={isAdmin ? 'Review and reply to tutor requests.' : 'Raise tickets with NMF administration.'}
                actions={
                    canCreate ? (
                        <button type="button" className={buttonClass} onClick={() => setShowForm((v) => !v)}>
                            {showForm ? 'Close' : 'New ticket'}
                        </button>
                    ) : null
                }
            />

            {canCreate && showForm && (
                <Panel className="mb-6">
                    <PanelHeader title="Create ticket" />
                    <Form
                        action="/support"
                        method="post"
                        className="space-y-4"
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}
                        onSuccess={() => setShowForm(false)}
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field label="Subject" error={errors.subject}>
                                    <input className={inputClass} name="subject" required />
                                </Field>
                                <Field label="Description" error={errors.description}>
                                    <textarea className={inputClass} name="description" rows={5} required />
                                </Field>
                                <div className="flex gap-2">
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Submitting…' : 'Submit ticket'}
                                    </button>
                                    <button type="button" className={secondaryButtonClass} onClick={() => setShowForm(false)}>
                                        Cancel
                                    </button>
                                </div>
                            </>
                        )}
                    </Form>
                </Panel>
            )}

            <div data-tour="support-list">
            <Panel>
                <PanelHeader title="Tickets" count={tickets.length} />
                {tickets.length === 0 ? (
                    <EmptyState title="No tickets yet" description={canCreate ? 'Create a ticket when you need admin help.' : 'Waiting for tutor requests.'} />
                ) : (
                    <ul className="space-y-3">
                        {tickets.map((ticket) => (
                            <li key={ticket.id} className="rounded-xl border border-slate-200 p-4">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <Link href={`/support/${ticket.id}`} className="font-semibold text-slate-900 hover:text-sky-700">
                                            #{ticket.id} · {ticket.subject}
                                        </Link>
                                        <div className="mt-1 text-xs text-slate-500">
                                            {ticket.teacher?.name}
                                            {ticket.updated_at ? ` · updated ${new Date(ticket.updated_at).toLocaleString()}` : ''}
                                            {` · ${ticket.messages_count || 0} messages`}
                                        </div>
                                        <div className="mt-2">
                                            <Badge variant={statusVariant[ticket.status] || 'slate'}>{ticket.status.replace('_', ' ')}</Badge>
                                        </div>
                                    </div>
                                    <RowAction as={Link} href={`/support/${ticket.id}`} tone="sky">
                                        Open
                                    </RowAction>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
            </div>
        </AppLayout>
    );
}
