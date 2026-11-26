import AppLayout from '../../Layouts/AppLayout';
import { Badge, EmptyState, PageHeader, Panel, PanelHeader } from '../../Components/ui';

export default function Admins({ admins = [] }) {
    return (
        <AppLayout title="Admins">
            <PageHeader
                title="Admins"
                description="Super Admin accounts on this portal. This directory is read-only — admins cannot edit or delete each other here."
            />

            <Panel>
                <PanelHeader title="Super Admins" count={admins.length} />
                {admins.length === 0 ? (
                    <EmptyState title="No Super Admins listed" description="Super Admin accounts will appear here." />
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {admins.map((admin) => (
                            <li
                                key={admin.id}
                                className="flex flex-col gap-2 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold text-slate-900">{admin.name}</span>
                                        <Badge variant={admin.is_active ? 'emerald' : 'slate'}>
                                            {admin.is_active ? 'Active' : 'Inactive'}
                                        </Badge>
                                        <Badge variant="sky">{admin.admin_role_label}</Badge>
                                    </div>
                                    <div className="mt-1 truncate text-sm text-slate-500">{admin.email}</div>
                                </div>
                                {admin.created_at ? (
                                    <div className="shrink-0 text-xs text-slate-400">
                                        Joined {new Date(admin.created_at).toLocaleDateString()}
                                    </div>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
        </AppLayout>
    );
}
