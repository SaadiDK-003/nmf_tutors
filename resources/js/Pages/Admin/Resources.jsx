import { Form, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { resourceUploadHint } from '../../lib/uploadHints';
import {
    Badge,
    EmptyState,
    Field,
    ListRow,
    MetaChip,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    RowActions,
    buttonClass,
    inputClass,
    secondaryButtonClass,
    selectClass,
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

const blank = {
    title: '',
    type: 'notes',
    description: '',
    course_id: '',
    visibility: 'course',
    is_published: true,
};

export default function Resources({
    resources = [],
    courses = [],
    types = [],
    visibilities = [],
    manageUrl = '/admin/resources',
}) {
    const [editing, setEditing] = useState(null);
    const [courseId, setCourseId] = useState('');
    const [visibility, setVisibility] = useState('course');
    const [query, setQuery] = useState('');
    const [filterCourseId, setFilterCourseId] = useState('');
    const { uploadLimits } = usePage().props;
    const [filterType, setFilterType] = useState('');

    const startCreate = () => {
        setEditing(null);
        setCourseId('');
        setVisibility('course');
    };

    const startEdit = (item) => {
        setEditing(item);
        setCourseId(item.course_id ? String(item.course_id) : '');
        setVisibility(item.visibility || 'course');
    };

    const filteredResources = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return resources.filter((item) => {
            if (filterCourseId && String(item.course_id || '') !== String(filterCourseId)) {
                return false;
            }

            if (filterType && item.type !== filterType) {
                return false;
            }

            if (!needle) {
                return true;
            }

            const haystack = `${item.title} ${item.type_label || ''} ${item.course?.title || ''} ${item.uploader?.name || ''} ${item.original_filename || ''}`.toLowerCase();

            return haystack.includes(needle);
        });
    }, [resources, query, filterCourseId, filterType]);

    const formKey = editing?.id ? `edit-${editing.id}` : 'create';
    const values = editing
        ? {
              ...editing,
              course_id: editing.course_id || '',
              description: editing.description || '',
          }
        : blank;

    return (
        <AppLayout title="Learning resources">
            <PageHeader
                title="Learning resources"
                description="Upload worksheets, notes, and reference files for courses and learners."
            />

            <div className="grid gap-6 xl:grid-cols-2">
                <div data-tour="resources-list">
                <Panel>
                    <PanelHeader title="Library files" count={filteredResources.length} />
                    <div className="mb-4 grid gap-3 @lg:grid-cols-2 @3xl:grid-cols-3">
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
                        <select
                            className={selectClass}
                            value={filterType}
                            onChange={(event) => setFilterType(event.target.value)}
                        >
                            <option value="">All types</option>
                            {types.map((type) => (
                                <option key={type.value} value={type.value}>
                                    {type.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    {filteredResources.length === 0 ? (
                        <EmptyState
                            title="No resources yet"
                            description="Upload a file for a course, or adjust your filters."
                        />
                    ) : (
                        <ul className="space-y-3">
                            {filteredResources.map((item) => (
                                <ListRow
                                    key={item.id}
                                    accent={item.is_published ? 'sky' : 'slate'}
                                    title={item.title}
                                    meta={
                                        <>
                                            <MetaChip label="Type" value={item.type_label || item.type} />
                                            <MetaChip label="Course" value={item.course?.title || 'Not linked'} />
                                            <MetaChip label="Audience" value={item.visibility_label || item.visibility} />
                                            <MetaChip label="Uploaded by" value={item.uploader?.name || 'Unknown'} />
                                        </>
                                    }
                                    badges={
                                        <>
                                            <Badge variant={item.is_published ? 'emerald' : 'slate'}>
                                                {item.is_published ? 'Published' : 'Draft'}
                                            </Badge>
                                            {item.original_filename ? (
                                                <Badge variant="sky" className="max-w-full whitespace-normal break-all">
                                                    {item.original_filename}
                                                </Badge>
                                            ) : null}
                                        </>
                                    }
                                    actions={
                                        <RowActions>
                                            <RowAction tone="primary" href={item.download_url}>
                                                Download
                                            </RowAction>
                                            <RowAction
                                                tone="sky"
                                                active={editing?.id === item.id}
                                                onClick={() => startEdit(item)}
                                            >
                                                {editing?.id === item.id ? 'Editing' : 'Edit'}
                                            </RowAction>
                                            <RowAction
                                                tone="danger"
                                                onClick={async () => {
                                                    const ok = await confirmDialog({
                                                        title: 'Delete this resource?',
                                                        message: `“${item.title}” will be removed from the library.`,
                                                        confirmLabel: 'Delete resource',
                                                        cancelLabel: 'Keep resource',
                                                        tone: 'danger',
                                                    });
                                                    if (ok) {
                                                        router.delete(`${manageUrl}/${item.id}`);
                                                    }
                                                }}
                                            >
                                                Delete
                                            </RowAction>
                                        </RowActions>
                                    }
                                />
                            ))}
                        </ul>
                    )}
                </Panel>
                </div>

                <Panel>
                    <PanelHeader title={editing ? `Edit: ${editing.title}` : 'Upload resource'} />
                    <Form
                        key={formKey}
                        action={editing ? `${manageUrl}/${editing.id}` : manageUrl}
                        method="post"
                        encType="multipart/form-data"
                        className="grid gap-4 @md:grid-cols-2"
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}
                        onSuccess={startCreate}
                    >
                        {({ errors, processing }) => (
                            <>
                                {editing && <input type="hidden" name="_method" value="put" />}
                                <Field label="Course" error={errors.course_id}>
                                    <select
                                        className={selectClass}
                                        name="course_id"
                                        value={courseId}
                                        required
                                        onChange={(event) => setCourseId(event.target.value)}
                                    >
                                        <option value="">Select course</option>
                                        {courses.map((course) => (
                                            <option key={course.id} value={course.id}>
                                                {course.title}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <div className="@md:col-span-2">
                                    <Field label="Title" error={errors.title}>
                                        <input
                                            className={inputClass}
                                            name="title"
                                            defaultValue={values.title}
                                            required
                                        />
                                    </Field>
                                </div>
                                <Field label="Type" error={errors.type}>
                                    <select
                                        className={selectClass}
                                        name="type"
                                        defaultValue={values.type}
                                    >
                                        {types.map((type) => (
                                            <option key={type.value} value={type.value}>
                                                {type.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Visibility" error={errors.visibility}>
                                    <select
                                        className={selectClass}
                                        name="visibility"
                                        value={visibility}
                                        onChange={(event) => setVisibility(event.target.value)}
                                    >
                                        {visibilities.map((item) => (
                                            <option key={item.value} value={item.value}>
                                                {item.label}
                                            </option>
                                        ))}
                                        {editing?.visibility === 'all_students' ? (
                                            <option value="all_students">All portal students/teachers</option>
                                        ) : null}
                                    </select>
                                    <p className="mt-1 text-xs text-slate-500">Who can download this file.</p>
                                </Field>
                                <div className="@md:col-span-2">
                                    <Field label="Description" error={errors.description}>
                                        <textarea
                                            className={inputClass}
                                            name="description"
                                            rows={3}
                                            defaultValue={values.description || ''}
                                        />
                                    </Field>
                                </div>
                                <Field label={editing ? 'Replace file (optional)' : 'File'} error={errors.file}>
                                    <input className={inputClass} type="file" name="file" required={!editing} />
                                    <p className="mt-1 text-xs text-slate-500">{resourceUploadHint(uploadLimits)}</p>
                                </Field>
                                <Field label="Status" error={errors.is_published}>
                                    <label className="flex h-[2.875rem] items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-700">
                                        <input type="hidden" name="is_published" value="0" />
                                        <input
                                            type="checkbox"
                                            name="is_published"
                                            value="1"
                                            defaultChecked={Boolean(values.is_published)}
                                        />
                                        Published
                                    </label>
                                </Field>
                                <div className="@md:col-span-2 flex gap-2">
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Saving…' : editing ? 'Save changes' : 'Upload'}
                                    </button>
                                    {editing && (
                                        <button type="button" className={secondaryButtonClass} onClick={startCreate}>
                                            Cancel
                                        </button>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </AppLayout>
    );
}
