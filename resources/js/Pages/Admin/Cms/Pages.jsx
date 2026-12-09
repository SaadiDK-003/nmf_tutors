import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../../Layouts/AppLayout';
import RichTextField from '../../../Components/RichTextField';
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
import {
    initialSlugManualLock,
    onSlugInputManualLock,
    onTitleBlurAutoSlug,
} from '../../../lib/autoSlugFields';
import { confirmDialog } from '../../../lib/confirmDialog';
import { focusFirstFieldError } from '../../../lib/focusFirstFieldError';

const blank = {
    title: '',
    slug: '',
    nav_label: '',
    excerpt: '',
    body: '',
    meta_title: '',
    meta_description: '',
    is_published: true,
    show_in_nav: true,
    sort_order: 0,
};

export default function Pages({ pages = [] }) {
    const [editing, setEditing] = useState(null);

    return (
        <AppLayout title="Website pages">
            <PageHeader title="Website pages" description="Edit public site content without developer involvement." />

            <div className="grid gap-6 xl:grid-cols-[1fr_1.1fr]">
                <Panel>
                    <PanelHeader title="Published pages" count={pages.length} />
                    {pages.length === 0 ? (
                        <EmptyState title="No pages yet" description="Create About, Curriculum, Policies, and more." />
                    ) : (
                        <ul className="space-y-3">
                            {pages.map((page) => (
                                <li key={page.id} className="rounded-xl border border-slate-200 p-4">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <div className="font-semibold text-slate-900">{page.title}</div>
                                            <div className="mt-1 text-xs text-slate-500">/{page.slug}</div>
                                            <div className="mt-2 flex flex-wrap gap-2">
                                                <Badge variant={page.is_published ? 'emerald' : 'slate'}>
                                                    {page.is_published ? 'Published' : 'Draft'}
                                                </Badge>
                                                {page.show_in_nav && <Badge variant="sky">In nav</Badge>}
                                            </div>
                                        </div>
                                        <RowActions>
                                            <RowAction tone="sky" onClick={() => setEditing(page)}>
                                                Edit
                                            </RowAction>
                                            <RowAction
                                                tone="danger"
                                                onClick={async () => {
                                                    const ok = await confirmDialog({
                                                        title: 'Delete this page?',
                                                        message: `“${page.title}” will be removed from the website.`,
                                                        confirmLabel: 'Delete page',
                                                        cancelLabel: 'Keep page',
                                                        tone: 'danger',
                                                    });
                                                    if (ok) {
                                                        router.delete(`/admin/cms/pages/${page.id}`);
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

                <Panel id="page-form-panel">
                    <PanelHeader title={editing ? `Edit: ${editing.title}` : 'Add page'} />
                    <Form
                        key={editing?.id ?? 'create'}
                        action={editing ? `/admin/cms/pages/${editing.id}` : '/admin/cms/pages'}
                        method={editing ? 'put' : 'post'}
                        className="space-y-4"
                        onSuccess={() => setEditing(null)}
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}>
                        {({ errors, processing }) => {
                            const values = editing ?? blank;
                            return (
                                <>
                                    <Field label="Title" error={errors.title}>
                                        <input
                                            className={inputClass}
                                            name="title"
                                            defaultValue={values.title}
                                            key={`title-${values.id || 'new'}`}
                                            onBlur={onTitleBlurAutoSlug}
                                            required
                                        />
                                    </Field>
                                    <Field label="Slug" error={errors.slug}>
                                        <input
                                            className={inputClass}
                                            name="slug"
                                            defaultValue={values.slug}
                                            key={`slug-${values.id || 'new'}`}
                                            data-manual={initialSlugManualLock(values.slug)}
                                            onInput={onSlugInputManualLock}
                                            required
                                        />
                                    </Field>
                                    <Field label="Nav label" error={errors.nav_label}>
                                        <input className={inputClass} name="nav_label" defaultValue={values.nav_label || ''} key={`nav-${values.id || 'new'}`} />
                                    </Field>
                                    <Field label="Excerpt" error={errors.excerpt}>
                                        <textarea className={inputClass} name="excerpt" rows={2} defaultValue={values.excerpt || ''} key={`ex-${values.id || 'new'}`} />
                                    </Field>
                                    <RichTextField
                                        name="body"
                                        label="Body"
                                        error={errors.body}
                                        defaultValue={values.body || ''}
                                        key={`body-${values.id || 'new'}`}
                                    />
                                    <div className="grid gap-4 @md:grid-cols-2">
                                        <Field label="Meta title" error={errors.meta_title}>
                                            <input className={inputClass} name="meta_title" defaultValue={values.meta_title || ''} key={`mt-${values.id || 'new'}`} />
                                        </Field>
                                        <Field label="Sort order" error={errors.sort_order}>
                                            <input className={inputClass} type="number" name="sort_order" defaultValue={values.sort_order ?? 0} key={`so-${values.id || 'new'}`} />
                                        </Field>
                                    </div>
                                    <Field label="Meta description" error={errors.meta_description}>
                                        <textarea className={inputClass} name="meta_description" rows={2} defaultValue={values.meta_description || ''} key={`md-${values.id || 'new'}`} />
                                    </Field>
                                    <div className="flex flex-wrap gap-4 text-sm">
                                        <label className="flex items-center gap-2">
                                            <input type="checkbox" name="is_published" value="1" defaultChecked={values.is_published} key={`pub-${values.id || 'new'}`} />
                                            Published
                                        </label>
                                        <label className="flex items-center gap-2">
                                            <input type="checkbox" name="show_in_nav" value="1" defaultChecked={values.show_in_nav} key={`navc-${values.id || 'new'}`} />
                                            Show in nav
                                        </label>
                                    </div>
                                    <div className="flex gap-2">
                                        <button className={buttonClass} disabled={processing}>
                                            {processing ? 'Saving…' : editing ? 'Save changes' : 'Create page'}
                                        </button>
                                        {editing && (
                                            <button type="button" className={secondaryButtonClass} onClick={() => setEditing(null)}>
                                                Cancel
                                            </button>
                                        )}
                                    </div>
                                </>
                            );
                        }}
                    </Form>
                </Panel>
            </div>
        </AppLayout>
    );
}
