import { Form, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import RichTextField from '../../Components/RichTextField';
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
} from '../../Components/ui';
import {
    initialSlugManualLock,
    onSlugInputManualLock,
    onTitleBlurAutoSlug,
} from '../../lib/autoSlugFields';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

const blank = {
    title: '',
    slug: '',
    category: 'general',
    audience: 'all',
    body: '',
    is_active: true,
    sort_order: 0,
};

export default function AssistantArticles({ articles = [], audiences = [] }) {
    const [editing, setEditing] = useState(null);

    const focusFormPanel = () => {
        requestAnimationFrame(() => {
            const panel = document.getElementById('assistant-article-form-panel');
            panel?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            const titleInput = panel?.querySelector('input[name="title"]');
            if (titleInput instanceof HTMLInputElement) {
                titleInput.focus({ preventScroll: true });
            }
        });
    };

    const startEdit = (article) => {
        setEditing(article);
    };

    useEffect(() => {
        if (!editing) {
            return;
        }

        // Form remounts with a new key when editing changes; wait for the new inputs.
        let frames = 0;
        let rafId = 0;
        const waitForForm = () => {
            frames += 1;
            const panel = document.getElementById('assistant-article-form-panel');
            const titleInput = panel?.querySelector('input[name="title"]');
            if (titleInput instanceof HTMLInputElement && titleInput.value === (editing.title || '')) {
                focusFormPanel();
                return;
            }
            if (frames < 20) {
                rafId = requestAnimationFrame(waitForForm);
            } else {
                focusFormPanel();
            }
        };
        rafId = requestAnimationFrame(waitForForm);
        return () => cancelAnimationFrame(rafId);
    }, [editing?.id]);

    return (
        <AppLayout title="Assistant articles">
            <PageHeader
                title="Assistant articles"
                description="Portal knowledge for the signed-in student/teacher chatbot. “Try asking” chips are a separate hardcoded list in the widget — not this article list."
            />

            <div id="assistant-articles-grid" className="grid items-start gap-6 lg:grid-cols-2">
                <Panel>
                    <PanelHeader title="Articles" count={articles.length} />
                    {articles.length === 0 ? (
                        <EmptyState title="No articles yet" />
                    ) : (
                        <ul className="space-y-3">
                            {articles.map((article) => (
                                <li key={article.id} className="rounded-xl border border-slate-200 p-4">
                                    <div className="flex justify-between gap-3">
                                        <div className="min-w-0">
                                            <div className="font-semibold text-slate-900">{article.title}</div>
                                            <p className="mt-1 line-clamp-2 text-sm text-slate-500">{article.body}</p>
                                            <div className="mt-2 flex flex-wrap gap-2">
                                                <Badge variant={article.is_active ? 'emerald' : 'slate'}>
                                                    {article.is_active ? 'Active' : 'Disabled'}
                                                </Badge>
                                                <Badge variant="sky">{article.audience_label}</Badge>
                                                <Badge variant="slate">{article.category}</Badge>
                                            </div>
                                        </div>
                                        <RowActions className="flex-col items-stretch sm:items-end">
                                            <RowAction
                                                tone="sky"
                                                active={editing?.id === article.id}
                                                onClick={() => startEdit(article)}
                                            >
                                                {editing?.id === article.id ? 'Editing' : 'Edit'}
                                            </RowAction>
                                            <RowAction
                                                tone="danger"
                                                onClick={async () => {
                                                    const ok = await confirmDialog({
                                                        title: 'Delete this article?',
                                                        message: 'The chatbot will stop using this documentation.',
                                                        confirmLabel: 'Delete article',
                                                        cancelLabel: 'Keep article',
                                                        tone: 'danger',
                                                    });
                                                    if (ok) {
                                                        router.delete(`/admin/assistant-articles/${article.id}`);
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

                <div
                    id="assistant-article-form-panel"
                    className={`scroll-mt-24 self-start ${editing ? 'order-first lg:order-none' : 'lg:sticky lg:top-24'}`}
                >
                    <Panel className={editing ? 'border-sky-300 ring-2 ring-sky-500/10' : ''}>
                        <PanelHeader title={editing ? 'Edit article' : 'Add article'} />
                        <Form
                            action={editing ? `/admin/assistant-articles/${editing.id}` : '/admin/assistant-articles'}
                            key={editing?.id ?? 'create'}
                            method={editing ? 'put' : 'post'}
                            className="space-y-4"
                            onSuccess={() => setEditing(null)}
                            options={{ preserveScroll: true }}
                            onError={() => queueMicrotask(focusFirstFieldError)}
                        >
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
                                                autoFocus={Boolean(editing)}
                                                onBlur={onTitleBlurAutoSlug}
                                                required
                                            />
                                        </Field>
                                        <Field label="Slug (optional)" error={errors.slug}>
                                            <input
                                                className={inputClass}
                                                name="slug"
                                                defaultValue={values.slug}
                                                key={`slug-${values.id || 'new'}`}
                                                data-manual={initialSlugManualLock(values.slug)}
                                                onInput={onSlugInputManualLock}
                                                placeholder="auto-from-title"
                                            />
                                        </Field>
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <Field label="Category" error={errors.category}>
                                                <input
                                                    className={inputClass}
                                                    name="category"
                                                    defaultValue={values.category}
                                                    key={`cat-${values.id || 'new'}`}
                                                    required
                                                />
                                            </Field>
                                            <Field label="Audience" error={errors.audience}>
                                                <select
                                                    className={inputClass}
                                                    name="audience"
                                                    defaultValue={values.audience}
                                                    key={`aud-${values.id || 'new'}`}
                                                >
                                                    {audiences.map((audience) => (
                                                        <option key={audience.value} value={audience.value}>
                                                            {audience.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </Field>
                                        </div>
                                        <RichTextField
                                            name="body"
                                            label="Body"
                                            error={errors.body}
                                            defaultValue={values.body || ''}
                                            key={`body-${values.id || 'new'}`}
                                            required
                                        />
                                        <Field label="Sort order" error={errors.sort_order}>
                                            <input
                                                className={inputClass}
                                                type="number"
                                                name="sort_order"
                                                defaultValue={values.sort_order ?? 0}
                                                key={`sort-${values.id || 'new'}`}
                                            />
                                        </Field>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                name="is_active"
                                                value="1"
                                                defaultChecked={values.is_active}
                                                key={`active-${values.id || 'new'}`}
                                            />
                                            Active (used by the chatbot)
                                        </label>
                                        <div className="flex flex-wrap gap-2">
                                            <button type="submit" className={buttonClass} disabled={processing}>
                                                {processing ? 'Saving…' : editing ? 'Update article' : 'Create article'}
                                            </button>
                                            {editing ? (
                                                <button
                                                    type="button"
                                                    className={secondaryButtonClass}
                                                    onClick={() => setEditing(null)}
                                                >
                                                    Cancel
                                                </button>
                                            ) : null}
                                        </div>
                                    </>
                                );
                            }}
                        </Form>
                    </Panel>
                </div>
            </div>
        </AppLayout>
    );
}
