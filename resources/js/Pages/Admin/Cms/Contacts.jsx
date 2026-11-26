import { router } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import { Badge, EmptyState, PageHeader, Panel, PanelHeader, RowAction, RowActions } from '../../../Components/ui';
import { confirmDialog } from '../../../lib/confirmDialog';

export default function Contacts({ submissions = [] }) {
    return (
        <AppLayout title="Contact inbox">
            <PageHeader title="Contact inbox" description="Messages from the public contact form." />

            <Panel>
                <PanelHeader title="Submissions" count={submissions.length} />
                {submissions.length === 0 ? (
                    <EmptyState title="No messages yet" description="Contact form submissions will appear here." />
                ) : (
                    <ul className="space-y-3">
                        {submissions.map((item) => (
                            <li key={item.id} className="rounded-xl border border-slate-200 p-4">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div className="font-semibold text-slate-900">{item.name}</div>
                                        <div className="mt-1 text-sm text-slate-500">
                                            <a href={`mailto:${item.email}`} className="text-sky-700">
                                                {item.email}
                                            </a>
                                            {item.subject ? ` · ${item.subject}` : ''}
                                        </div>
                                        <p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{item.message}</p>
                                        <div className="mt-3 flex flex-wrap items-center gap-2">
                                            <Badge variant={item.status === 'new' ? 'gold' : 'slate'}>{item.status}</Badge>
                                            <span className="text-xs text-slate-400">{new Date(item.created_at).toLocaleString()}</span>
                                        </div>
                                    </div>
                                    <RowActions>
                                        {item.status === 'new' && (
                                            <RowAction
                                                tone="sky"
                                                onClick={() => router.post(`/admin/cms/contacts/${item.id}/read`)}
                                            >
                                                Mark read
                                            </RowAction>
                                        )}
                                        <RowAction
                                            tone="danger"
                                            onClick={async () => {
                                                const ok = await confirmDialog({
                                                    title: 'Delete this message?',
                                                    message: 'This contact form submission will be removed permanently.',
                                                    confirmLabel: 'Delete message',
                                                    cancelLabel: 'Keep message',
                                                    tone: 'danger',
                                                });
                                                if (ok) {
                                                    router.delete(`/admin/cms/contacts/${item.id}`);
                                                }
                                            }}
                                        >
                                            Delete
                                        </RowAction>
                                    </RowActions>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
