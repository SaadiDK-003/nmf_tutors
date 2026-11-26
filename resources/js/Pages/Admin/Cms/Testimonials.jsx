import { Form, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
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

const blank = {
    name: '',
    detail: '',
    quote: '',
    youtube_url: '',
    is_published: true,
    sort_order: 0,
};

function nextSortOrder(items) {
    if (items.length === 0) {
        return 10;
    }

    return Math.max(...items.map((item) => Number(item.sort_order) || 0)) + 10;
}

function putTestimonial(item, patch, options = {}) {
    router.put(
        `/admin/cms/testimonials/${item.id}`,
        {
            name: item.name,
            detail: item.detail || '',
            quote: item.quote || '',
            youtube_url: item.youtube_url,
            sort_order: item.sort_order,
            is_published: item.is_published,
            ...patch,
        },
        { preserveScroll: true, ...options,
            onError: () => queueMicrotask(focusFirstFieldError)
        },
    );
}

export default function Testimonials({ testimonials = [] }) {
    const [editing, setEditing] = useState(null);
    const [formOpen, setFormOpen] = useState(testimonials.length === 0);
    const [previewId, setPreviewId] = useState(null);

    const defaults = useMemo(() => {
        if (editing) {
            return editing;
        }

        return {
            ...blank,
            sort_order: nextSortOrder(testimonials),
        };
    }, [editing, testimonials]);

    const openCreate = () => {
        setEditing(null);
        setFormOpen(true);
        window.requestAnimationFrame(() => {
            document.getElementById('testimonial-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const openEdit = (item) => {
        setEditing(item);
        setFormOpen(true);
        window.requestAnimationFrame(() => {
            document.getElementById('testimonial-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    const closeForm = () => {
        setEditing(null);
        setFormOpen(testimonials.length === 0);
    };

    const move = (index, direction) => {
        const swapIndex = direction === 'up' ? index - 1 : index + 1;
        if (swapIndex < 0 || swapIndex >= testimonials.length) {
            return;
        }

        const orderedIds = testimonials.map((item) => item.id);
        const swapId = orderedIds[swapIndex];
        orderedIds[swapIndex] = orderedIds[index];
        orderedIds[index] = swapId;

        router.post(
            '/admin/cms/testimonials/reorder',
            { ordered_ids: orderedIds },
            { preserveScroll: true,
            onError: () => queueMicrotask(focusFirstFieldError)
        },
        );
    };

    return (
        <AppLayout title="Testimonials">
            <PageHeader
                title="Homepage testimonials"
                description="Paste YouTube links for student stories. Videos stream from YouTube — nothing heavy is stored on our server."
                actions={
                    <button type="button" className={buttonClass} onClick={openCreate}>
                        Add testimonial
                    </button>
                }
            />

            <div className="mb-6 rounded-2xl border border-sky-100 bg-sky-50 px-4 py-3 text-sm leading-relaxed text-sky-950">
                <p className="font-semibold">Quick guide</p>
                <ol className="mt-1 list-decimal space-y-0.5 pl-5 text-sky-900/90">
                    <li>Upload the clip to YouTube (unlisted or public).</li>
                    <li>Click <span className="font-medium">Add testimonial</span>, enter the name, and paste the YouTube URL.</li>
                    <li>Use <span className="font-medium">Move up / Move down</span> to set homepage order.</li>
                </ol>
            </div>

            <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.85fr)]">
                <Panel>
                    <PanelHeader title="On the homepage" count={testimonials.length} />

                    {testimonials.length === 0 ? (
                        <EmptyState
                            title="No testimonials yet"
                            description="Add a YouTube link to show the first student story on the homepage."
                        />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {testimonials.map((item, index) => {
                                const isPreview = previewId === item.id;

                                return (
                                    <li key={item.id} className="py-4 first:pt-0 last:pb-0">
                                        <div className="flex gap-4">
                                            <button
                                                type="button"
                                                onClick={() => setPreviewId(isPreview ? null : item.id)}
                                                className="relative h-24 w-40 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/40"
                                                title={isPreview ? 'Hide preview' : 'Preview video'}
                                            >
                                                {item.thumbnail_url ? (
                                                    <img
                                                        src={item.thumbnail_url}
                                                        alt=""
                                                        className="h-full w-full object-cover"
                                                    />
                                                ) : (
                                                    <span className="flex h-full items-center justify-center text-xs text-white/70">
                                                        YouTube
                                                    </span>
                                                )}
                                                <span className="absolute inset-x-0 bottom-0 bg-black/55 py-0.5 text-center text-[10px] font-semibold text-white">
                                                    {isPreview ? 'Hide' : 'Preview'}
                                                </span>
                                            </button>

                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-start justify-between gap-2">
                                                    <div className="min-w-0">
                                                        <div className="truncate font-semibold text-slate-900">{item.name}</div>
                                                        {item.detail ? (
                                                            <p className="mt-0.5 truncate text-sm text-slate-500">{item.detail}</p>
                                                        ) : null}
                                                    </div>
                                                    <Badge variant={item.is_published ? 'emerald' : 'slate'}>
                                                        {item.is_published ? 'Visible' : 'Hidden'}
                                                    </Badge>
                                                </div>

                                                {item.quote ? (
                                                    <p className="mt-2 line-clamp-2 text-sm text-slate-600">“{item.quote}”</p>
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
                                                        disabled={index === testimonials.length - 1}
                                                        onClick={() => move(index, 'down')}
                                                    >
                                                        Move down
                                                    </RowAction>
                                                    <RowAction
                                                        tone="neutral"
                                                        onClick={() =>
                                                            putTestimonial(item, {
                                                                is_published: !item.is_published,
                                                            })
                                                        }
                                                    >
                                                        {item.is_published ? 'Hide' : 'Show'}
                                                    </RowAction>
                                                    <RowAction tone="sky" onClick={() => openEdit(item)}>
                                                        Edit
                                                    </RowAction>
                                                    <RowAction
                                                        tone="danger"
                                                        onClick={async () => {
                                                            const ok = await confirmDialog({
                                                                title: `Delete ${item.name}'s testimonial?`,
                                                                message: 'This YouTube testimonial will be removed from the website. This cannot be undone.',
                                                                confirmLabel: 'Delete',
                                                                cancelLabel: 'Keep',
                                                                tone: 'danger',
                                                            });
                                                            if (ok) {
                                                                router.delete(`/admin/cms/testimonials/${item.id}`, {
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

                                        {isPreview && item.embed_url ? (
                                            <div className="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-black">
                                                <iframe
                                                    title={`${item.name} preview`}
                                                    src={item.embed_url}
                                                    className="mx-auto block aspect-video w-full max-h-[28rem] border-0"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                    allowFullScreen
                                                />
                                            </div>
                                        ) : null}
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </Panel>

                {formOpen ? (
                    <Panel>
                        <div id="testimonial-form">
                            <PanelHeader title={editing ? `Edit · ${editing.name}` : 'Add a testimonial'} />
                            <p className="mb-4 text-sm text-slate-500">
                                Paste a full YouTube link (watch, youtu.be, shorts, or embed).
                            </p>

                            <Form
                                action={editing ? `/admin/cms/testimonials/${editing.id}` : '/admin/cms/testimonials'}
                                key={editing?.id ?? 'create'}
                                method={editing ? 'put' : 'post'}
                                className="space-y-4"
                                onSuccess={() => {
                                    setEditing(null);
                                    setFormOpen(false);
                                }}
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Student name" error={errors.name}>
                                            <input
                                                className={inputClass}
                                                name="name"
                                                defaultValue={defaults.name}
                                                placeholder="e.g. Ayan"
                                                required
                                            />
                                        </Field>

                                        <Field label="Subtitle (optional)" error={errors.detail}>
                                            <input
                                                className={inputClass}
                                                name="detail"
                                                defaultValue={defaults.detail || ''}
                                                placeholder="e.g. Student · A Level"
                                            />
                                        </Field>

                                        <Field label="Short quote (optional)" error={errors.quote}>
                                            <textarea
                                                className={inputClass}
                                                name="quote"
                                                rows={2}
                                                defaultValue={defaults.quote || ''}
                                                maxLength={500}
                                                placeholder="A short line shown under the name"
                                            />
                                        </Field>

                                        <Field label="YouTube URL" error={errors.youtube_url}>
                                            <input
                                                className={inputClass}
                                                type="url"
                                                name="youtube_url"
                                                defaultValue={defaults.youtube_url || ''}
                                                placeholder="https://www.youtube.com/watch?v=…"
                                                required
                                            />
                                            <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                                                Example: https://www.youtube.com/watch?v=aIASiLBh9oo
                                            </p>
                                        </Field>

                                        {editing?.embed_url ? (
                                            <div className="overflow-hidden rounded-xl border border-slate-200 bg-black">
                                                <p className="border-b border-white/10 bg-slate-900 px-3 py-2 text-xs font-medium text-slate-300">
                                                    Current video
                                                </p>
                                                <iframe
                                                    title="Current YouTube video"
                                                    src={editing.embed_url}
                                                    className="mx-auto block aspect-video w-full max-h-56 border-0"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                    allowFullScreen
                                                />
                                            </div>
                                        ) : null}

                                        <input type="hidden" name="sort_order" value={defaults.sort_order ?? 0} />

                                        <label className="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700">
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
                                                    Uncheck to keep the entry saved but hidden from visitors.
                                                </span>
                                            </span>
                                        </label>

                                        <div className="flex flex-wrap gap-2 pt-1">
                                            <button type="submit" className={buttonClass} disabled={processing}>
                                                {processing ? 'Saving…' : editing ? 'Save changes' : 'Save & publish'}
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
                                <svg viewBox="0 0 24 24" className="h-8 w-8" fill="currentColor" aria-hidden>
                                    <path d="M8 5.5v13l11-6.5L8 5.5Z" />
                                </svg>
                            </div>
                            <h3 className="relative mt-5 font-display text-xl font-semibold tracking-tight text-slate-900">
                                Ready when you are
                            </h3>
                            <p className="relative mt-2 max-w-xs text-sm leading-relaxed text-slate-500">
                                Select <span className="font-semibold text-slate-700">Edit</span> on a row, or paste a
                                new YouTube link for the homepage.
                            </p>
                            <button type="button" className={`${buttonClass} relative mt-6`} onClick={openCreate}>
                                Add testimonial
                            </button>
                        </div>
                    </Panel>
                )}
            </div>
        </AppLayout>
    );
}
