import { usePage } from '@inertiajs/react';
import { secondaryButtonClass } from './ui';

function buildUrl(resource, format, filters = {}) {
    const params = new URLSearchParams({ resource, format });
    Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            params.set(key, String(value));
        }
    });

    return `/admin/exports?${params.toString()}`;
}

export default function ExportToolbar({ resource, filters = {}, className = '' }) {
    const { auth } = usePage().props;
    const canExport = Boolean(auth?.user?.capabilities?.exports);

    if (!canExport) {
        return null;
    }

    return (
        <div className={`flex flex-wrap items-center gap-2 ${className}`}>
            <a href={buildUrl(resource, 'csv', filters)} className={`${secondaryButtonClass} !py-2 text-xs`}>
                Export CSV
            </a>
            <a href={buildUrl(resource, 'pdf', filters)} className={`${secondaryButtonClass} !py-2 text-xs`}>
                Export PDF
            </a>
        </div>
    );
}
