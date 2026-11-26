import AppLayout from '../../Layouts/AppLayout';
import { Badge, EmptyState, ListRow, MetaChip, PageHeader, Panel, PanelHeader } from '../../Components/ui';

function formatWhen(value) {
    if (!value) {
        return '—';
    }

    try {
        return new Date(value).toLocaleString();
    } catch {
        return value;
    }
}

export default function AuditLogs({ logs = [] }) {
    return (
        <AppLayout title="Audit logs">
            <PageHeader
                title="Audit logs"
                description="Activity trail for registration submissions, approvals, account changes, and schedule updates. Open People → Teacher/Student applicants for the full submitted form."
            />

            <Panel>
                <PanelHeader title="Recent activity" count={logs.length} />
                {logs.length === 0 ? (
                    <EmptyState title="No audit events yet" description="Registration submissions and admin account or schedule actions will appear here." />
                ) : (
                    <ul className="space-y-3">
                        {logs.map((log) => (
                            <ListRow
                                key={log.id}
                                accent={log.action_tone || 'sky'}
                                title={
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant={log.action_tone || 'sky'}>{log.action_label || log.action}</Badge>
                                        {log.subject_label ? (
                                            <span className="text-sm font-medium text-slate-700">{log.subject_label}</span>
                                        ) : null}
                                    </div>
                                }
                                meta={
                                    <>
                                        <MetaChip label="By" value={log.user?.name || 'System'} />
                                        <MetaChip label="When" value={formatWhen(log.created_at)} />
                                        {log.ip_address ? <MetaChip label="IP" value={log.ip_address} /> : null}
                                        {(log.details || []).map((detail) => (
                                            <MetaChip key={`${log.id}-${detail.label}`} label={detail.label} value={detail.value} />
                                        ))}
                                    </>
                                }
                            />
                        ))}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
