import { Form, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import SoftPhoto from '../../../Components/SoftPhoto';
import AppLayout from '../../../Layouts/AppLayout';
import {
    Badge,
    EmptyState,
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    RowActions,
    buttonClass,
    inputClass,
    secondaryButtonClass,
} from '../../../Components/ui';
import { confirmDialog } from '../../../lib/confirmDialog';
import { focusFirstFieldError } from '../../../lib/focusFirstFieldError';
import { imageUploadHint } from '../../../lib/uploadHints';

const blank = {
    name: '',
    subjects: '',
    qualifications: '',
    experience: '',
    is_published: true,
    sort_order: 0,
    create_account: false,
    email: '',
};

function nextSortOrder(items) {
    if (items.length === 0) {
        return 10;
    }

    return Math.max(...items.map((item) => Number(item.sort_order) || 0)) + 10;
}

function putTeacher(item, patch, options = {}) {
    router.put(
        `/admin/cms/teachers/${item.id}`,
        {
            name: item.name,
            subjects: item.subjects || '',
            qualifications: item.qualifications || '',
            experience: item.experience || '',
            sort_order: item.sort_order,
            is_published: item.is_published,
            ...patch,
        },
        { preserveScroll: true, ...options,
            onError: () => queueMicrotask(focusFirstFieldError)
        },
    );
}

export default function Teachers({ teachers = [] }) {
    const { uploadLimits } = usePage().props;
    const { flash } = usePage().props;
    const [editing, setEditing] = useState(null);
    const [formOpen, setFormOpen] = useState(teachers.length === 0);
    const [createAccount, setCreateAccount] = useState(false);
    const [createAccountEmail, setCreateAccountEmail] = useState('');

    const defaults = useMemo(() => {
        if (editing) {
            return editing;
        }

        return {
            ...blank,
            sort_order: nextSortOrder(teachers),
        };
    }, [editing, teachers]);

    const canOfferAccount = !editing || !editing.has_portal_account;

    const openCreate = () => {
        setEditing(null);
        setCreateAccount(false);
        setCreateAccountEmail('');
        setFormOpen(true);
        window.requestAnimationFrame(() => {
            document.getElementById('teacher-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const openEdit = (item) => {
        setEditing(item);
        setCreateAccount(false);
        setCreateAccountEmail('');
        setFormOpen(true);
        window.requestAnimationFrame(() => {
            document.getElementById('teacher-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const closeForm = () => {
        setEditing(null);
        setCreateAccount(false);
        setCreateAccountEmail('');
        setFormOpen(teachers.length === 0);
    };

    const move = (index, direction) => {
        const swapIndex = direction === 'up' ? index - 1 : index + 1;
        if (swapIndex < 0 || swapIndex >= teachers.length) {
            return;
        }

        const orderedIds = teachers.map((item) => item.id);
        const swapId = orderedIds[swapIndex];
        orderedIds[swapIndex] = orderedIds[index];
        orderedIds[index] = swapId;

        router.post('/admin/cms/teachers/reorder', { ordered_ids: orderedIds }, { preserveScroll: true,
            onError: () => queueMicrotask(focusFirstFieldError)
        });
    };

    const createPortalFromList = (item) => {
        const email = window.prompt(`Email for ${item.name}'s portal account`);
        if (!email || !email.trim()) {
            return;
        }

        router.post(
            `/admin/cms/teachers/${item.id}/create-account`,
            { email: email.trim() },
            { preserveScroll: true,
            onError: () => queueMicrotask(focusFirstFieldError)
        },
        );
    };

    return (
        <AppLayout title="Teachers">
            <PageHeader
                title="Homepage teachers"
                description="Add and manage teacher profiles for the Meet Our Teachers section on the public homepage."
                actions={
                    <button type="button" className={buttonClass} onClick={openCreate}>
                        Add teacher
                    </button>
                }
            />

            {flash?.temp_password ? (
                <div className="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-950 shadow-sm">
                    <p className="font-semibold">Temporary password — copy now (shown only once)</p>
                    <p className="mt-2 font-mono text-base tracking-wide text-amber-950">{flash.temp_password}</p>
                    <p className="mt-2 text-amber-900/80">
                        It was also emailed to the teacher. They must change it after first login.
                    </p>
                </div>
            ) : null}

            <div className="mb-6 rounded-2xl border border-sky-100 bg-sky-50 px-4 py-3 text-sm leading-relaxed text-sky-950">
                <p className="font-semibold">Quick guide</p>
                <ol className="mt-1 list-decimal space-y-0.5 pl-5 text-sky-900/90">
                    <li>
                        Click <span className="font-medium">Add teacher</span> and enter their name and subject focus.
                    </li>
                    <li>Upload a clear portrait photo (JPG/PNG/WebP, up to 5MB).</li>
                    <li>
                        Optionally check <span className="font-medium">Create portal account</span> so they appear on Find
                        a Tutor and can sign in.
                    </li>
                    <li>
                        Use <span className="font-medium">Move up / Move down</span> to set homepage order. Only published
                        profiles appear on the site.
                    </li>
                </ol>
            </div>

            <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.85fr)]">
                <Panel>
                    <PanelHeader title="Teachers on the homepage" count={teachers.length} />

                    {teachers.length === 0 ? (
                        <EmptyState
                            title="No teachers yet"
                            description="Add the first teacher profile to show it on the homepage."
                        />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {teachers.map((item, index) => (
                                <li key={item.id} className="py-4 first:pt-0 last:pb-0">
                                    <div className="flex gap-4">
                                        <div className="relative h-24 w-20 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                                            <SoftPhoto
                                                src={item.photo_url}
                                                alt={item.name}
                                                imgClassName="object-cover object-top"
                                            />
                                        </div>

                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-start justify-between gap-2">
                                                <div className="min-w-0">
                                                    <div className="truncate font-semibold text-slate-900">{item.name}</div>
                                                    {item.subjects ? (
                                                        <p className="mt-0.5 truncate text-sm text-sky-700">{item.subjects}</p>
                                                    ) : null}
                                                </div>
                                                <div className="flex flex-wrap gap-1.5">
                                                    <Badge variant={item.is_published ? 'emerald' : 'slate'}>
                                                        {item.is_published ? 'Visible' : 'Hidden'}
                                                    </Badge>
                                                    {item.has_portal_account ? (
                                                        <Badge variant="sky">Portal account</Badge>
                                                    ) : null}
                                                </div>
                                            </div>

                                            {item.has_portal_account && item.portal_email ? (
                                                <p className="mt-1.5 truncate text-xs text-slate-500">{item.portal_email}</p>
                                            ) : null}

                                            {item.experience ? (
                                                <p className="mt-2 line-clamp-2 text-sm text-slate-600">{item.experience}</p>
                                            ) : null}

                                            <RowActions className="mt-3">
                                                <RowAction
                                                    tone="neutral"
                                                    disabled={index === 0}
                                                    onClick={() => move(index, 'up')}
                                                >
                                                    Move up
                                                </RowAction>
                                                <RowAction
                                                    tone="neutral"
                                                    disabled={index === teachers.length - 1}
                                                    onClick={() => move(index, 'down')}
                                                >
                                                    Move down
                                                </RowAction>
                                                <RowAction
                                                    tone="neutral"
                                                    onClick={() =>
                                                        putTeacher(item, {
                                                            is_published: !item.is_published,
                                                        })
                                                    }
                                                >
                                                    {item.is_published ? 'Hide' : 'Show'}
                                                </RowAction>
                                                <RowAction tone="sky" onClick={() => openEdit(item)}>
                                                    Edit
                                                </RowAction>
                                                {!item.has_portal_account ? (
                                                    <RowAction tone="emerald" onClick={() => createPortalFromList(item)}>
                                                        Create account
                                                    </RowAction>
                                                ) : null}
                                                <RowAction
                                                    tone="danger"
                                                    onClick={async () => {
                                                        const ok = await confirmDialog({
                                                            title: `Delete ${item.name}'s profile?`,
                                                            message: 'This teacher profile will be removed from the website. This cannot be undone.',
                                                            confirmLabel: 'Delete profile',
                                                            cancelLabel: 'Keep profile',
                                                            tone: 'danger',
                                                        });
                                                        if (ok) {
                                                            router.delete(`/admin/cms/teachers/${item.id}`, {
                                                                preserveScroll: true,
            onError: () => queueMicrotask(focusFirstFieldError)
        });
                                                        }
                                                    }}
                                                >
                                                    Delete
                                                </RowAction>
                                            </RowActions>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                {formOpen ? (
                    <Panel>
                        <div id="teacher-form">
                            <PanelHeader title={editing ? `Edit · ${editing.name}` : 'Add a teacher'} />
                            <p className="mb-3 text-sm text-slate-500">
                                {editing
                                    ? 'Leave photo empty to keep the current image.'
                                    : 'Name, photo, and optional portal account.'}
                            </p>

                            <Form
                                action={editing ? `/admin/cms/teachers/${editing.id}` : '/admin/cms/teachers'}
                                key={editing?.id ?? 'create'}
                                method={editing ? 'put' : 'post'}
                                encType="multipart/form-data"
                                className="space-y-3"
                                onSuccess={() => {
                                    setEditing(null);
                                    setCreateAccount(false);
                                    setCreateAccountEmail('');
                                    setFormOpen(false);
                                }}
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Full name" error={errors.name}>
                                            <input
                                                className={inputClass}
                                                name="name"
                                                defaultValue={defaults.name}
                                                placeholder="e.g. Moaz Bin Saleem"
                                                required
                                            />
                                        </Field>

                                        <Field label="Subjects / focus" error={errors.subjects}>
                                            <input
                                                className={inputClass}
                                                name="subjects"
                                                defaultValue={defaults.subjects || ''}
                                                placeholder="e.g. Economics and Business Studies"
                                            />
                                        </Field>

                                        <Field label="Qualifications (short)" error={errors.qualifications}>
                                            <textarea
                                                className={inputClass}
                                                name="qualifications"
                                                rows={2}
                                                defaultValue={defaults.qualifications || ''}
                                                placeholder="Degrees, certifications, years of experience"
                                            />
                                        </Field>

                                        <Field label="Full bio / experience" error={errors.experience}>
                                            <textarea
                                                className={inputClass}
                                                name="experience"
                                                rows={3}
                                                defaultValue={defaults.experience || ''}
                                                placeholder="Shown in the Read more profile on the homepage"
                                            />
                                        </Field>

                                        <Field label={editing ? 'Replace photo (optional)' : 'Photo'} error={errors.photo}>
                                            <input
                                                className={inputClass}
                                                type="file"
                                                name="photo"
                                                accept="image/png,image/jpeg,image/webp,.png,.jpg,.jpeg,.webp"
                                                required={!editing}
                                            />
                                            <p className="mt-1 text-xs text-slate-500">{imageUploadHint(uploadLimits)}</p>
                                        </Field>

                                        {editing ? (
                                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                                <p className="border-b border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600">
                                                    Current photo
                                                </p>
                                                <div className="mx-auto h-28 w-full">
                                                    <SoftPhoto
                                                        src={editing.photo_url}
                                                        alt={editing.name}
                                                        imgClassName="object-contain object-top"
                                                    />
                                                </div>
                                            </div>
                                        ) : null}

                                        <input type="hidden" name="sort_order" value={defaults.sort_order ?? 0} />

                                        <label className="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700">
                                            <input
                                                type="checkbox"
                                                name="is_published"
                                                value="1"
                                                defaultChecked={defaults.is_published}
                                                className="mt-0.5"
                                            />
                                            <span>
                                                <span className="font-semibold text-slate-900">Show on homepage</span>
                                                <span className="mt-0.5 block text-xs text-slate-500">
                                                    Uncheck to keep saved but hidden.
                                                </span>
                                            </span>
                                        </label>

                                        {canOfferAccount ? (
                                            <div className="space-y-2 rounded-xl border border-sky-200 bg-sky-50/80 px-3 py-2.5">
                                                <label className="flex items-start gap-3 text-sm text-slate-700">
                                                    <input
                                                        type="checkbox"
                                                        name="create_account"
                                                        value="1"
                                                        checked={createAccount}
                                                        onChange={(e) => setCreateAccount(e.target.checked)}
                                                        className="mt-0.5"
                                                    />
                                                    <span>
                                                        <span className="font-semibold text-slate-900">
                                                            Create portal account
                                                        </span>
                                                        <span className="mt-0.5 block text-xs text-slate-500">
                                                            Temp password emailed; they must change it after login.
                                                        </span>
                                                    </span>
                                                </label>
                                                {createAccount ? (
                                                    <Field label="Account email" error={errors.email}>
                                                        <input
                                                            className={inputClass}
                                                            type="email"
                                                            name="email"
                                                            value={createAccountEmail}
                                                            onChange={(e) => setCreateAccountEmail(e.target.value)}
                                                            placeholder="teacher@example.com"
                                                            required
                                                        />
                                                    </Field>
                                                ) : null}
                                            </div>
                                        ) : editing?.has_portal_account ? (
                                            <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-900">
                                                <p className="font-semibold">Portal account linked</p>
                                                <p className="mt-0.5 text-xs text-emerald-800/90">
                                                    {editing.portal_email || 'Signed in teacher account'}
                                                </p>
                                            </div>
                                        ) : null}

                                        <div className="flex flex-wrap gap-2 pt-0.5">
                                            <button type="submit" className={buttonClass} disabled={processing}>
                                                {processing
                                                    ? 'Saving…'
                                                    : editing
                                                      ? createAccount
                                                          ? 'Save & create account'
                                                          : 'Save changes'
                                                      : createAccount
                                                        ? 'Save & create account'
                                                        : 'Save & publish'}
                                            </button>
                                            <button type="button" className={secondaryButtonClass} onClick={closeForm}>
                                                Cancel
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    </Panel>
                ) : (
                    <Panel className="overflow-hidden !p-0 xl:sticky xl:top-20">
                        <div className="relative flex flex-col items-center justify-center bg-[radial-gradient(ellipse_at_top,_#e0f2fe_0%,_#f8fafc_55%,_#ffffff_100%)] px-6 py-10 text-center">
                            <div className="pointer-events-none absolute inset-0 opacity-40 [background-image:radial-gradient(#94a3b8_1px,transparent_1px)] [background-size:16px_16px]" />
                            <div className="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-600 text-white shadow-[0_18px_40px_-18px_rgba(2,132,199,0.9)]">
                                <svg viewBox="0 0 24 24" className="h-8 w-8" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden>
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"
                                    />
                                </svg>
                            </div>
                            <h3 className="relative mt-5 font-display text-xl font-semibold tracking-tight text-slate-900">
                                Ready when you are
                            </h3>
                            <p className="relative mt-2 max-w-xs text-sm leading-relaxed text-slate-500">
                                Select <span className="font-semibold text-slate-700">Edit</span> on a profile, or add a
                                new teacher to the homepage.
                            </p>
                            <button type="button" className={`${buttonClass} relative mt-6`} onClick={openCreate}>
                                Add teacher
                            </button>
                        </div>
                    </Panel>
                )}
            </div>
        </AppLayout>
    );
}
