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
    excerpt: '',
    body: '',
    meta_title: '',
    meta_description: '',
    status: 'draft',
    published_at: '',
};

export default function BlogPosts({ posts = [] }) {
    const [editing, setEditing] = useState(null);

    return (
        <AppLayout title="Blog">
            <PageHeader title="Blog / learning resources" description="SEO-friendly articles for the public site." />

            <div className="grid gap-6 xl:grid-cols-2">
                <Panel>
                    <PanelHeader title="Posts" count={posts.length} />
                    {posts.length === 0 ? (
                        <EmptyState title="No posts yet" />
                    ) : (
                        <ul className="space-y-3">
                            {posts.map((post) => (
                                <li key={post.id} className="rounded-xl border border-slate-200 p-4">
                                    <div className="flex justify-between gap-3">
                                        <div>
                                            <div className="font-semibold text-slate-900">{post.title}</div>
                                            <div className="mt-1 text-xs text-slate-500">/blog/{post.slug}</div>
                                            <div className="mt-2">
                                                <Badge variant={post.status === 'published' ? 'emerald' : 'slate'}>{post.status}</Badge>
                                            </div>
                                        </div>
                                        <RowActions className="flex-col items-stretch sm:items-end">
                                            <RowAction tone="sky" onClick={() => setEditing(post)}>
                                                Edit
                                            </RowAction>
                                            <RowAction
                                                tone="danger"
                                                onClick={async () => {
                                                    const ok = await confirmDialog({
                                                        title: 'Delete this blog post?',
                                                        message: `“${post.title}” will be removed permanently.`,
                                                        confirmLabel: 'Delete post',
                                                        cancelLabel: 'Keep post',
                                                        tone: 'danger',
                                                    });
                                                    if (ok) {
                                                        router.delete(`/admin/cms/blog/${post.id}`);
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

                <Panel>
                    <PanelHeader title={editing ? `Edit: ${editing.title}` : 'New post'} />
                    <Form
                        key={editing?.id ?? 'create'}
                        action={editing ? `/admin/cms/blog/${editing.id}` : '/admin/cms/blog'}
                        method={editing ? 'put' : 'post'}
                        className="space-y-4"
                        onSuccess={() => setEditing(null)}
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}>
                        {({ errors, processing }) => {
                            const values = editing ?? blank;
                            const publishedAt = values.published_at
                                ? new Date(values.published_at).toISOString().slice(0, 16)
                                : '';
                            return (
                                <>
                                    <Field label="Title" error={errors.title}>
                                        <input
                                            className={inputClass}
                                            name="title"
                                            defaultValue={values.title}
                                            key={`t-${values.id || 'new'}`}
                                            onBlur={onTitleBlurAutoSlug}
                                            required
                                        />
                                    </Field>
                                    <Field label="Slug" error={errors.slug}>
                                        <input
                                            className={inputClass}
                                            name="slug"
                                            defaultValue={values.slug}
                                            key={`s-${values.id || 'new'}`}
                                            data-manual={initialSlugManualLock(values.slug)}
                                            onInput={onSlugInputManualLock}
                                            required
                                        />
                                    </Field>
                                    <Field label="Excerpt" error={errors.excerpt}>
                                        <textarea className={inputClass} name="excerpt" rows={2} defaultValue={values.excerpt || ''} key={`e-${values.id || 'new'}`} />
                                    </Field>
                                    <RichTextField
                                        name="body"
                                        label="Body"
                                        error={errors.body}
                                        defaultValue={values.body || ''}
                                        key={`b-${values.id || 'new'}`}
                                        required
                                    />
                                    <div className="grid gap-4 @md:grid-cols-2">
                                        <Field label="Status" error={errors.status}>
                                            <select className={inputClass} name="status" defaultValue={values.status || 'draft'} key={`st-${values.id || 'new'}`}>
                                                <option value="draft">Draft</option>
                                                <option value="published">Published</option>
                                            </select>
                                        </Field>
                                        <Field label="Published at" error={errors.published_at}>
                                            <input className={inputClass} type="datetime-local" name="published_at" defaultValue={publishedAt} key={`pa-${values.id || 'new'}`} />
                                        </Field>
                                    </div>
                                    <Field label="Meta title" error={errors.meta_title}>
                                        <input className={inputClass} name="meta_title" defaultValue={values.meta_title || ''} key={`mt-${values.id || 'new'}`} />
                                    </Field>
                                    <Field label="Meta description" error={errors.meta_description}>
                                        <textarea className={inputClass} name="meta_description" rows={2} defaultValue={values.meta_description || ''} key={`md-${values.id || 'new'}`} />
                                    </Field>
                                    <div className="flex gap-2">
                                        <button className={buttonClass} disabled={processing}>
                                            {processing ? 'Saving…' : editing ? 'Save changes' : 'Create post'}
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
