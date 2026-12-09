import { Form, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import TeacherAccountProfileFields from '../../Components/admin/TeacherAccountProfileFields';
import DynamicCustomFields from '../../Components/DynamicCustomFields';
import ExportToolbar from '../../Components/ExportToolbar';
import PasswordInput from '../../Components/PasswordInput';
import TeacherAvailabilityPicker from '../../Components/registration/TeacherAvailabilityPicker';
import ListFilters from '../../Components/ListFilters';
import {
    Badge,
    buttonClass,
    EmptyState,
    Field,
    inputClass,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    RowActions,
    secondaryButtonClass,
    selectClass,
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function roleBadge(user) {
    if (user.role === 'admin') {
        return {
            label: user.admin_role_label || (user.admin_role === 'support' ? 'Support Staff' : 'Super Admin'),
            variant: user.admin_role === 'support' ? 'slate' : 'gold',
        };
    }

    if (user.role === 'teacher') {
        return { label: 'Teacher', variant: 'gold' };
    }

    return { label: 'Student', variant: 'sky' };
}

const emptyTeacherProfile = {
    phone: '',
    city: '',
    country: '',
    degree_title: '',
    subjects: [],
    subjects_other: '',
    qualifications: '',
    curriculum_expertise: [],
    curriculum_other: '',
    teaching_levels: [],
    experience: '',
    payment_arrangement: '',
    hourly_rate_pkr: '',
    monthly_rate_8h_pkr: '',
    monthly_rate_12h_pkr: '',
    cv_url: null,
    profile_photo_url: null,
    agreed_teacher_agreement_at: null,
    agreed_no_private_solicitation_at: null,
    agreed_info_accurate_at: null,
};

export default function Users({
    users,
    roles,
    canManageStaff = false,
    customFields = { teacher: [], student: [] },
    customFieldValues = {},
    catalogs = {},
}) {
    const [editing, setEditing] = useState(null);
    const [createOpen, setCreateOpen] = useState(false);
    const [editAvailability, setEditAvailability] = useState([]);
    const [teacherProfile, setTeacherProfile] = useState(emptyTeacherProfile);
    const [createRole, setCreateRole] = useState('student');
    const [query, setQuery] = useState('');
    const [roleFilter, setRoleFilter] = useState('');
    const [activeFilter, setActiveFilter] = useState('');

    const openCreate = () => {
        setEditing(null);
        setCreateOpen(true);
        window.requestAnimationFrame(() => {
            document.getElementById('account-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const closeCreate = () => {
        setCreateOpen(false);
    };

    const filtersActive = Boolean(query.trim() || roleFilter || activeFilter);

    const filteredUsers = useMemo(() => {
        const needle = query.trim().toLowerCase();

        return users.filter((user) => {
            if (roleFilter && user.role !== roleFilter) {
                return false;
            }

            if (activeFilter === '1' && !user.is_active) {
                return false;
            }

            if (activeFilter === '0' && user.is_active) {
                return false;
            }

            if (!needle) {
                return true;
            }

            const haystack = `${user.name || ''} ${user.email || ''}`.toLowerCase();

            return haystack.includes(needle);
        });
    }, [users, query, roleFilter, activeFilter]);

    const clearFilters = () => {
        setQuery('');
        setRoleFilter('');
        setActiveFilter('');
    };

    const createFields = useMemo(() => {
        if (createRole === 'admin') {
            return [];
        }

        return customFields[createRole] ?? [];
    }, [customFields, createRole]);

    const editingFields = useMemo(() => {
        if (!editing || editing.role === 'admin') {
            return [];
        }

        return customFields[editing.role] ?? [];
    }, [customFields, editing]);

    const startEdit = (user) => {
        setCreateOpen(false);
        setEditing(user);
        setEditAvailability(user.availability_slots || []);
        setTeacherProfile({
            phone: user.phone || '',
            city: user.city || '',
            country: user.country || '',
            degree_title: user.degree_title || '',
            subjects: user.subjects || [],
            subjects_other: user.subjects_other || '',
            qualifications: user.qualifications || '',
            curriculum_expertise: user.curriculum_expertise || [],
            curriculum_other: user.curriculum_other || '',
            teaching_levels: user.teaching_levels || [],
            experience: user.experience || '',
            payment_arrangement: user.payment_arrangement || '',
            hourly_rate_pkr: user.hourly_rate_pkr ?? '',
            monthly_rate_8h_pkr: user.monthly_rate_8h_pkr ?? '',
            monthly_rate_12h_pkr: user.monthly_rate_12h_pkr ?? '',
            cv_url: user.cv_url || null,
            profile_photo_url: user.profile_photo_url || null,
            agreed_teacher_agreement_at: user.agreed_teacher_agreement_at || null,
            agreed_no_private_solicitation_at: user.agreed_no_private_solicitation_at || null,
            agreed_info_accurate_at: user.agreed_info_accurate_at || null,
        });
        window.requestAnimationFrame(() => {
            document.getElementById('account-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    useEffect(() => {
        if (!editing) {
            setEditAvailability([]);
            setTeacherProfile(emptyTeacherProfile);
        }
    }, [editing]);

    const updateTeacherProfile = (key, value) => {
        setTeacherProfile((current) => ({ ...current, [key]: value }));
    };

    const deleteAccount = async (user) => {
        const ok = await confirmDialog({
            title: `Delete ${user.name}?`,
            message:
                'This permanently deletes the account and related portal data. The email becomes available for a new registration. This cannot be undone.',
            confirmLabel: 'Delete account',
            cancelLabel: 'Keep account',
            tone: 'danger',
        });

        if (!ok) {
            return;
        }

        if (editing?.id === user.id) {
            setEditing(null);
        }

        router.delete(`/admin/users/${user.id}`);
    };

    return (
        <AppLayout title="Accounts">
            <PageHeader
                title="Accounts"
                description={
                    canManageStaff
                        ? 'Manage teachers, students, and Support Staff (limited operational admins).'
                        : 'Create and manage teacher and student portal access.'
                }
                actions={
                    <button type="button" className={`${buttonClass} 2xl:hidden`} onClick={openCreate}>
                        Add account
                    </button>
                }
            />

            <div className="grid grid-cols-1 items-start gap-6 2xl:grid-cols-12 2xl:gap-8">
                <div className={`min-w-0 ${editing ? '2xl:col-span-8' : '2xl:col-span-9'}`} data-tour="accounts-list">
                    <Panel>
                        <PanelHeader
                            title="User directory"
                            description="Teachers, students, and staff with portal access"
                            action={
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="rounded-full bg-slate-100/90 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200/70">
                                        {filtersActive ? `${filteredUsers.length} / ${users.length}` : users.length}
                                    </span>
                                    <ExportToolbar
                                        resource="users"
                                        filters={{ role: roleFilter, is_active: activeFilter }}
                                    />
                                </div>
                            }
                        />

                        <ListFilters columns={3}>
                            <input
                                className={`${inputClass} min-w-0 @md:col-span-2 @2xl:col-span-1`}
                                type="search"
                                placeholder="Search name or email…"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                aria-label="Search accounts"
                            />
                            <select
                                className={`${selectClass} min-w-0 text-sm`}
                                value={roleFilter}
                                onChange={(event) => setRoleFilter(event.target.value)}
                                aria-label="Filter by role"
                            >
                                <option value="">All roles</option>
                                <option value="teacher">Teacher</option>
                                <option value="student">Student</option>
                                {canManageStaff ? <option value="admin">Support Staff</option> : null}
                            </select>
                            <select
                                className={`${selectClass} min-w-0 text-sm`}
                                value={activeFilter}
                                onChange={(event) => setActiveFilter(event.target.value)}
                                aria-label="Filter by status"
                            >
                                <option value="">Active + inactive</option>
                                <option value="1">Active only</option>
                                <option value="0">Inactive only</option>
                            </select>
                        </ListFilters>

                        {filtersActive ? (
                            <div className="mb-4">
                                <button type="button" className={secondaryButtonClass} onClick={clearFilters}>
                                    Clear filters
                                </button>
                            </div>
                        ) : null}

                        {users.length === 0 ? (
                            <EmptyState
                                title="No accounts yet"
                                description="Use Add account to create the first teacher or student login."
                            />
                        ) : filteredUsers.length === 0 ? (
                            <EmptyState
                                title="No accounts match these filters"
                                description="Try another name, email, role, or status."
                            />
                        ) : (
                            <>
                                <ul className="space-y-3 md:hidden">
                                    {filteredUsers.map((user) => {
                                        const badge = roleBadge(user);

                                        return (
                                            <li
                                                key={user.id}
                                                className={`rounded-xl border border-slate-200 p-4 ${
                                                    editing?.id === user.id ? 'border-sky-300 bg-sky-50/80' : ''
                                                }`}
                                            >
                                                <div className="flex items-start justify-between gap-3">
                                                    <div className="min-w-0 flex-1">
                                                        <div className="font-semibold text-slate-900">{user.name}</div>
                                                        <div className="mt-0.5 break-all font-mono text-xs text-slate-500">
                                                            {user.email}
                                                        </div>
                                                        <div className="mt-3 flex flex-wrap gap-2">
                                                            <Badge variant={badge.variant}>{badge.label}</Badge>
                                                            <Badge variant={user.is_active ? 'emerald' : 'slate'}>
                                                                <span
                                                                    className={`h-1.5 w-1.5 rounded-full ${
                                                                        user.is_active
                                                                            ? 'bg-emerald-500'
                                                                            : 'bg-slate-400'
                                                                    }`}
                                                                />
                                                                {user.is_active ? 'Active' : 'Deactivated'}
                                                            </Badge>
                                                        </div>
                                                    </div>
                                                    <RowActions className="shrink-0 flex-col items-stretch">
                                                        {user.can_edit ? (
                                                            <RowAction
                                                                tone="sky"
                                                                active={editing?.id === user.id}
                                                                onClick={() => startEdit(user)}
                                                            >
                                                                {editing?.id === user.id ? 'Editing' : 'Edit'}
                                                            </RowAction>
                                                        ) : null}
                                                        {user.can_delete ? (
                                                            <RowAction
                                                                tone="danger"
                                                                onClick={() => deleteAccount(user)}
                                                            >
                                                                Delete
                                                            </RowAction>
                                                        ) : null}
                                                    </RowActions>
                                                </div>
                                            </li>
                                        );
                                    })}
                                </ul>

                                <div className="hidden overflow-x-auto md:block">
                                    <table className="min-w-full text-left text-sm">
                                        <thead className="border-b border-slate-200 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th className="px-3 py-2.5">Name</th>
                                                <th className="px-3 py-2.5">Email</th>
                                                <th className="px-3 py-2.5">Role</th>
                                                <th className="px-3 py-2.5">Status</th>
                                                <th className="px-3 py-2.5 text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {filteredUsers.map((user) => {
                                                const badge = roleBadge(user);

                                                return (
                                                    <tr
                                                        key={user.id}
                                                        className={`transition hover:bg-slate-50/70 ${
                                                            editing?.id === user.id ? 'bg-sky-50/80' : ''
                                                        }`}
                                                    >
                                                        <td className="px-3 py-3 font-semibold text-slate-900">
                                                            {user.name}
                                                        </td>
                                                        <td className="px-3 py-3 font-mono text-xs text-slate-600 sm:text-sm">
                                                            {user.email}
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            <Badge variant={badge.variant}>{badge.label}</Badge>
                                                        </td>
                                                        <td className="px-3 py-3">
                                                            <Badge variant={user.is_active ? 'emerald' : 'slate'}>
                                                                <span
                                                                    className={`h-1.5 w-1.5 rounded-full ${
                                                                        user.is_active
                                                                            ? 'bg-emerald-500'
                                                                            : 'bg-slate-400'
                                                                    }`}
                                                                />
                                                                {user.is_active ? 'Active' : 'Deactivated'}
                                                            </Badge>
                                                        </td>
                                                        <td className="px-3 py-3 text-right">
                                                            <RowActions align="end">
                                                                {user.can_edit ? (
                                                                    <RowAction
                                                                        tone="sky"
                                                                        active={editing?.id === user.id}
                                                                        onClick={() => startEdit(user)}
                                                                    >
                                                                        {editing?.id === user.id
                                                                            ? 'Editing'
                                                                            : 'Edit'}
                                                                    </RowAction>
                                                                ) : null}
                                                                {user.can_delete ? (
                                                                    <RowAction
                                                                        tone="danger"
                                                                        onClick={() => deleteAccount(user)}
                                                                    >
                                                                        Delete
                                                                    </RowAction>
                                                                ) : null}
                                                            </RowActions>
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                            </>
                        )}
                    </Panel>
                </div>

                <div
                    id="account-form-panel"
                    className={`min-w-0 2xl:sticky 2xl:top-24 ${editing ? '2xl:col-span-4' : '2xl:col-span-3'}`}
                >
                    {editing ? (
                        <Panel className="overflow-hidden border-sky-300 ring-2 ring-sky-500/10">
                            <div className="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wide text-sky-700">Editing account</p>
                                    <h2 className="mt-1 text-lg font-bold tracking-tight text-slate-900">{editing.name}</h2>
                                    <p className="text-xs text-slate-500">Update their details, then save changes.</p>
                                </div>
                                <button
                                    type="button"
                                    className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                                    onClick={() => setEditing(null)}
                                    aria-label="Close edit form"
                                >
                                    ✕
                                </button>
                            </div>
                            <Form
                                key={editing.id}
                                action={`/admin/users/${editing.id}`}
                                method="put"
                                encType="multipart/form-data"
                                className="space-y-4"
                                onSuccess={() => setEditing(null)}
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Full Name" error={errors.name}>
                                            <input className={inputClass} name="name" defaultValue={editing.name} required />
                                        </Field>
                                        <Field label="Email Address" error={errors.email}>
                                            <input
                                                className={inputClass}
                                                type="email"
                                                name="email"
                                                defaultValue={editing.email}
                                                required
                                            />
                                        </Field>
                                        <Field label="New Password (leave blank to keep current)" error={errors.password}>
                                            <PasswordInput
                                                className={inputClass}
                                                name="password"
                                                placeholder="Leave blank to preserve password"
                                            />
                                        </Field>
                                        {editing.role === 'admin' ? (
                                            <>
                                                <input type="hidden" name="role" value="admin" />
                                                <input type="hidden" name="admin_role" value="support" />
                                                <div className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                                                    Role: Support Staff (limited operational access)
                                                </div>
                                            </>
                                        ) : (
                                            <Field label="Account Role" error={errors.role}>
                                                <select className={inputClass} name="role" defaultValue={editing.role} required>
                                                    {roles
                                                        .filter((role) => role.value !== 'admin')
                                                        .map((role) => (
                                                            <option key={role.value} value={role.value}>
                                                                {role.label}
                                                            </option>
                                                        ))}
                                                </select>
                                            </Field>
                                        )}
                                        <Field label="Account Status" error={errors.is_active}>
                                            {editing.can_toggle_active ? (
                                                <select
                                                    className={inputClass}
                                                    name="is_active"
                                                    defaultValue={editing.is_active ? '1' : '0'}
                                                    required
                                                >
                                                    <option value="1">Active</option>
                                                    <option value="0">Deactivated</option>
                                                </select>
                                            ) : (
                                                <>
                                                    <input type="hidden" name="is_active" value={editing.is_active ? '1' : '0'} />
                                                    <div className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                                                        {editing.is_active ? 'Active' : 'Deactivated'} — you cannot change
                                                        status on your own account.
                                                    </div>
                                                </>
                                            )}
                                            {editing.can_toggle_active ? (
                                                <p className="text-xs text-slate-500">
                                                    Use this to activate or deactivate the account.
                                                </p>
                                            ) : null}
                                        </Field>
                                        {editing.role === 'teacher' && (
                                            <>
                                                <TeacherAccountProfileFields
                                                    catalogs={catalogs}
                                                    values={teacherProfile}
                                                    onChange={updateTeacherProfile}
                                                    errors={errors}
                                                />
                                                <Field
                                                    label="Availability"
                                                    error={errors.availability || null}
                                                >
                                                    {editing.availability_label && (
                                                        <p className="mb-2 text-xs text-slate-500">
                                                            On file: {editing.availability_label}
                                                        </p>
                                                    )}
                                                    <TeacherAvailabilityPicker
                                                        name="availability"
                                                        value={editAvailability}
                                                        errors={errors}
                                                        onChange={setEditAvailability}
                                                    />
                                                </Field>
                                            </>
                                        )}
                                        <DynamicCustomFields
                                            fields={editingFields}
                                            values={customFieldValues[editing.id] || {}}
                                            errors={errors}
                                        />
                                        <div className="flex items-center gap-3 pt-2">
                                            <button className={`${buttonClass} flex-1`} disabled={processing}>
                                                {processing ? 'Saving…' : 'Save Changes'}
                                            </button>
                                            <button type="button" className={secondaryButtonClass} onClick={() => setEditing(null)}>
                                                Cancel
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    ) : (
                        <Panel className={createOpen ? '' : 'hidden 2xl:block'}>
                            <div className="mb-5 flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                                <div>
                                    <h2 className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg">Add account</h2>
                                    <p className="mt-0.5 text-sm text-slate-500">
                                        {canManageStaff
                                            ? 'Teachers, students, or Support Staff'
                                            : 'Create login credentials for a teacher or student'}
                                    </p>
                                </div>
                                {createOpen ? (
                                    <button
                                        type="button"
                                        className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 2xl:hidden"
                                        onClick={closeCreate}
                                        aria-label="Close create form"
                                    >
                                        ✕
                                    </button>
                                ) : null}
                            </div>
                            <Form
                                action="/admin/users"
                                method="post"
                                className="space-y-4"
                                resetOnSuccess
                                onSuccess={closeCreate}
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Full Name" error={errors.name}>
                                            <input className={inputClass} name="name" placeholder="John Doe" required />
                                        </Field>
                                        <Field label="Email Address" error={errors.email}>
                                            <input
                                                className={inputClass}
                                                type="email"
                                                name="email"
                                                placeholder="john@example.com"
                                                required
                                            />
                                        </Field>
                                        <Field label="Initial Password" error={errors.password}>
                                            <PasswordInput
                                                className={inputClass}
                                                name="password"
                                                placeholder="••••••••"
                                                required
                                            />
                                        </Field>
                                        <Field label="Account Role" error={errors.role}>
                                            <select
                                                className={inputClass}
                                                name="role"
                                                value={createRole}
                                                onChange={(e) => setCreateRole(e.target.value)}
                                                required
                                            >
                                                {roles.map((role) => (
                                                    <option key={role.value} value={role.value}>
                                                        {role.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        {createRole === 'admin' && (
                                            <input type="hidden" name="admin_role" value="support" />
                                        )}
                                        {createRole === 'admin' && (
                                            <p className="text-xs text-slate-500">
                                                Support Staff can run day-to-day ops (accounts, schedules, tickets) but cannot edit
                                                CMS, settings, fields, or audit logs.
                                            </p>
                                        )}
                                        <DynamicCustomFields fields={createFields} errors={errors} />
                                        <div className="flex flex-wrap gap-2">
                                            <button className={`${buttonClass} flex-1`} disabled={processing}>
                                                {processing ? 'Creating Account…' : 'Create Account'}
                                            </button>
                                            {createOpen ? (
                                                <button
                                                    type="button"
                                                    className={`${secondaryButtonClass} 2xl:hidden`}
                                                    onClick={closeCreate}
                                                >
                                                    Cancel
                                                </button>
                                            ) : null}
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
