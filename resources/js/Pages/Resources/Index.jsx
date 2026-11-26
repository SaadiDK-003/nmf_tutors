import { useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Badge,
    EmptyState,
    ListRow,
    MetaChip,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    inputClass,
    selectClass,
} from '../../Components/ui';

export default function Index({ resources = [] }) {
    const [query, setQuery] = useState('');
    const [filterCourseId, setFilterCourseId] = useState('');

    const courses = useMemo(() => {
        const map = new Map();

        resources.forEach((item) => {
            if (item.course?.id) {
                map.set(item.course.id, item.course.title);
            }
        });

        return [...map.entries()]
            .map(([id, title]) => ({ id, title }))
            .sort((a, b) => a.title.localeCompare(b.title));
    }, [resources]);

    const filteredResources = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return resources.filter((item) => {
            if (filterCourseId && String(item.course?.id || '') !== String(filterCourseId)) {
                return false;
            }

            if (!needle) {
                return true;
            }

            const haystack = `${item.title} ${item.type_label || ''} ${item.course?.title || ''} ${item.uploader?.name || ''} ${item.original_filename || ''}`.toLowerCase();

            return haystack.includes(needle);
        });
    }, [resources, query, filterCourseId]);

    return (
        <AppLayout title="Resources">
            <PageHeader
                title="Resources"
                description="Worksheets, notes, and reference files shared with you."
            />
            <div data-tour="resources-list">
            <Panel>
                <PanelHeader title="Available files" count={filteredResources.length} />
                {resources.length > 0 ? (
                    <div className="mb-4 grid gap-3 @md:grid-cols-2">
                        <input
                            className={inputClass}
                            type="search"
                            placeholder="Search title or file…"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                        />
                        <select
                            className={selectClass}
                            value={filterCourseId}
                            onChange={(event) => setFilterCourseId(event.target.value)}
                        >
                            <option value="">All courses</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>
                    </div>
                ) : null}
                {filteredResources.length === 0 ? (
                    <EmptyState
                        title="No resources yet"
                        description="When teachers or admins publish files for your courses, they will appear here."
                    />
                ) : (
                    <ul className="space-y-3">
                        {filteredResources.map((item) => (
                            <ListRow
                                key={item.id}
                                accent="sky"
                                title={item.title}
                                meta={
                                    <>
                                        <MetaChip label="Type" value={item.type_label || item.type} />
                                        <MetaChip label="Course" value={item.course?.title || 'Not linked'} />
                                        {item.uploader?.name ? (
                                            <MetaChip label="Shared by" value={item.uploader.name} />
                                        ) : null}
                                    </>
                                }
                                badges={
                                    item.original_filename ? (
                                        <Badge variant="sky">{item.original_filename}</Badge>
                                    ) : null
                                }
                                actions={
                                    <RowAction
                                        tone="primary"
                                        href={item.download_url || `/resources/${item.id}/download`}
                                    >
                                        Download
                                    </RowAction>
                                }
                            />
                        ))}
                    </ul>
                )}
            </Panel>
            </div>
        </AppLayout>
    );
}
