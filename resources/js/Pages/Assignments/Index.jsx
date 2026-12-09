import { Form, Link, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import StudentMultiSelect from '../../Components/StudentMultiSelect';
import { attachmentUploadHint } from '../../lib/uploadHints';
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
    formatPortalDateTime,
    humanizeStatus,
    inputClass,
    secondaryButtonClass,
    selectClass,
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function statusVariant(status) {
    if (status === 'published') {
        return 'emerald';
    }
    if (status === 'closed') {
        return 'rose';
    }
    return 'slate';
}

function rowAccent(item) {
    if (item.is_overdue) {
        return 'rose';
    }
    if (item.status === 'closed') {
        return 'slate';
    }
    return 'sky';
}

export default function Index({
    assignments = [],
    courses = [],
    sessions = [],
    canCreate = false,
}) {
    const { uploadLimits } = usePage().props;
    const [showForm, setShowForm] = useState(false);
    const [courseId, setCourseId] = useState('');
    const [query, setQuery] = useState('');
    const [filterCourseId, setFilterCourseId] = useState('');
    const [filterStatus, setFilterStatus] = useState('');
    const [filterDue, setFilterDue] = useState('');

    const selectedCourse = useMemo(
        () => courses.find((course) => String(course.id) === String(courseId)) || null,
        [courses, courseId],
    );

    const courseStudents = selectedCourse?.students ?? [];
    const courseSessions = useMemo(
        () => sessions.filter((session) => String(session.course_id) === String(courseId)),
        [sessions, courseId],
    );

    const filterCourses = useMemo(() => {
        const byId = new Map();

        for (const item of assignments) {
            if (item.course?.id && !byId.has(item.course.id)) {
                byId.set(item.course.id, item.course);
            }
        }

        return Array.from(byId.values()).sort((a, b) =>
            String(a.title || '').localeCompare(String(b.title || '')),
        );
    }, [assignments]);

    const filteredAssignments = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return assignments.filter((item) => {
            if (filterCourseId && String(item.course?.id || '') !== String(filterCourseId)) {
                return false;
            }

            if (filterStatus && item.status !== filterStatus) {
                return false;
            }

            if (filterDue === 'overdue' && !item.is_overdue) {
                return false;
            }

            if (filterDue === 'upcoming' && (!item.due_at || item.is_overdue)) {
                return false;
            }

            if (!needle) {
                return true;
            }

            const haystack = [
                item.title,
                item.course?.title,
                item.teacher?.name,
                item.assigned_to_label,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return haystack.includes(needle);
        });
    }, [assignments, query, filterCourseId, filterStatus, filterDue]);

    return (
        <AppLayout title="Assignments">
            <PageHeader
                title="Assignments"
                description="Create coursework, collect submissions, and return feedback."
                actions={
                    canCreate ? (
                        <button type="button" className={buttonClass} onClick={() => setShowForm((v) => !v)}>
                            {showForm ? 'Close form' : 'New assignment'}
                        </button>
                    ) : null
                }
            />

            {canCreate && showForm && (
                <Panel className="mb-6">
                    <PanelHeader title="Create assignment" />
                    <Form
                        action="/assignments"
                        method="post"
                        encType="multipart/form-data"
                        className="grid gap-4 @md:grid-cols-2"
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}
                        onSuccess={() => {
                            setShowForm(false);
                            setCourseId('');
                        }}
                    >
                        {({ errors, processing }) => (
                            <>
                                <Field label="Course" error={errors.course_id}>
                                    <select
                                        className={selectClass}
                                        name="course_id"
                                        required
                                        value={courseId}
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
                                <Field label="Title" error={errors.title}>
                                    <input className={inputClass} name="title" required defaultValue="" />
                                </Field>
                                <div className="@md:col-span-2">
                                    <Field label="Instructions (optional)" error={errors.instructions}>
                                        <textarea className={inputClass} name="instructions" rows={4} />
                                        <p className="mt-1 text-xs text-slate-500">Optional.</p>
                                    </Field>
                                </div>
                                <Field label="Deadline" error={errors.due_at}>
                                    <input className={inputClass} type="datetime-local" name="due_at" required />
                                    <p className="mt-1 text-xs text-slate-500">
                                        Required — students see this as the due date. Late work can still be submitted.
                                    </p>
                                </Field>
                                <Field label="Attachment (optional)" error={errors.attachment}>
                                    <input className={inputClass} type="file" name="attachment" />
                                    <p className="mt-1 text-xs text-slate-500">{attachmentUploadHint(uploadLimits)}</p>
                                </Field>
                                <div className="@md:col-span-2">
                                    <Field label="Students" error={errors.student_ids || errors['student_ids.0']}>
                                        {courseId ? (
                                            <>
                                                <StudentMultiSelect
                                                    key={`students-${courseId}`}
                                                    students={courseStudents}
                                                    name="student_ids[]"
                                                    error={errors.student_ids || errors['student_ids.0']}
                                                />
                                                <p className="mt-1 text-xs text-slate-500">
                                                    Leave empty to assign all students enrolled in this course. Select one
                                                    or more to limit who can see it.
                                                </p>
                                            </>
                                        ) : (
                                            <p className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">
                                                Select a course first to choose students.
                                            </p>
                                        )}
                                    </Field>
                                </div>
                                <Field label="Class session" error={errors.class_session_id}>
                                    <select
                                        key={`session-${courseId}`}
                                        className={selectClass}
                                        name="class_session_id"
                                        defaultValue=""
                                        disabled={!courseId}
                                    >
                                        <option value="">None</option>
                                        {courseSessions.map((session) => (
                                            <option key={session.id} value={session.id}>
                                                {session.label}
                                            </option>
                                        ))}
                                    </select>
                                    <p className="mt-1 text-xs text-slate-500">
                                        Optional — link this assignment to a specific class time on the course timetable.
                                    </p>
                                </Field>
                                <Field label="Status" error={errors.status}>
                                    <select className={selectClass} name="status" defaultValue="published">
                                        <option value="draft">Draft</option>
                                        <option value="published">Published</option>
                                        <option value="closed">Closed</option>
                                    </select>
                                </Field>
                                <div className="@md:col-span-2 flex gap-2">
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Creating…' : 'Create assignment'}
                                    </button>
                                    <button
                                        type="button"
                                        className={secondaryButtonClass}
                                        onClick={() => {
                                            setShowForm(false);
                                            setCourseId('');
                                        }}
                                    >
                                        Cancel
                                    </button>
                                </div>
                            </>
                        )}
                    </Form>
                </Panel>
            )}

            <div data-tour="assignments-list">
            <Panel>
                <PanelHeader title="All assignments" count={filteredAssignments.length} />
                {assignments.length > 0 ? (
                    <div className="mb-4 grid gap-3 @md:grid-cols-2 @2xl:grid-cols-4">
                        <input
                            className={inputClass}
                            type="search"
                            placeholder="Search title, course, teacher…"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                        />
                        <select
                            className={selectClass}
                            value={filterCourseId}
                            onChange={(event) => setFilterCourseId(event.target.value)}
                        >
                            <option value="">All courses</option>
                            {filterCourses.map((course) => (
                                <option key={course.id} value={course.id}>
                                    {course.title}
                                </option>
                            ))}
                        </select>
                        <select
                            className={selectClass}
                            value={filterStatus}
                            onChange={(event) => setFilterStatus(event.target.value)}
                        >
                            <option value="">All statuses</option>
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="closed">Closed</option>
                        </select>
                        <select
                            className={selectClass}
                            value={filterDue}
                            onChange={(event) => setFilterDue(event.target.value)}
                        >
                            <option value="">All due dates</option>
                            <option value="overdue">Overdue</option>
                            <option value="upcoming">Upcoming</option>
                        </select>
                    </div>
                ) : null}
                {assignments.length === 0 ? (
                    <EmptyState title="No assignments yet" description="Teachers can publish coursework for enrolled students." />
                ) : filteredAssignments.length === 0 ? (
                    <EmptyState
                        title="No matching assignments"
                        description="Try a different search or adjust your filters."
                    />
                ) : (
                    <ul className="space-y-3">
                        {filteredAssignments.map((item) => (
                            <ListRow
                                key={item.id}
                                accent={rowAccent(item)}
                                title={
                                    <Link
                                        href={`/assignments/${item.id}`}
                                        className="text-base font-semibold tracking-tight text-slate-900 transition hover:text-sky-700"
                                    >
                                        {item.title}
                                    </Link>
                                }
                                meta={
                                    <>
                                        <MetaChip label="Course" value={item.course?.title || 'Not linked'} />
                                        {item.teacher?.name ? (
                                            <MetaChip label="Assigned by" value={item.teacher.name} />
                                        ) : null}
                                        {item.assigned_to_label ? (
                                            <MetaChip label="Assigned to" value={item.assigned_to_label} />
                                        ) : null}
                                        {item.due_at ? (
                                            <MetaChip
                                                label="Due"
                                                value={formatPortalDateTime(item.due_at)}
                                                tone={item.is_overdue ? 'danger' : 'default'}
                                            />
                                        ) : null}
                                    </>
                                }
                                badges={
                                    <>
                                        <Badge variant={statusVariant(item.status)}>{humanizeStatus(item.status)}</Badge>
                                        {item.is_overdue && <Badge variant="rose">Overdue</Badge>}
                                        {item.my_submission && <Badge variant="sky">Submitted</Badge>}
                                        {item.my_submission?.feedback && <Badge variant="gold">Feedback</Badge>}
                                        {item.can_manage && (
                                            <Badge variant="cyan">{item.submissions_count} submissions</Badge>
                                        )}
                                    </>
                                }
                                actions={
                                    <RowActions>
                                        <RowAction as={Link} href={`/assignments/${item.id}`} tone="primary">
                                            View assignment
                                        </RowAction>
                                        {item.can_manage && (
                                            <RowAction
                                                tone="danger"
                                                onClick={async () => {
                                                    const ok = await confirmDialog({
                                                        title: 'Delete this assignment?',
                                                        message: `“${item.title}” and its submissions will be removed. This cannot be undone.`,
                                                        confirmLabel: 'Delete assignment',
                                                        cancelLabel: 'Keep assignment',
                                                        tone: 'danger',
                                                    });
                                                    if (ok) {
                                                        router.delete(`/assignments/${item.id}`);
                                                    }
                                                }}
                                            >
                                                Delete
                                            </RowAction>
                                        )}
                                    </RowActions>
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
