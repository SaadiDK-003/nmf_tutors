import { Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import HomeLayout from '../../Components/CmsEditor/layouts/HomeLayout';
import PublicLayout from '../../Layouts/PublicLayout';
import { setByPath } from '../../lib/setByPath';

function deepClone(value) {
    return JSON.parse(JSON.stringify(value));
}

function firstValidationMessage(errors) {
    const first = Object.values(errors || {})[0];

    if (Array.isArray(first)) {
        return first[0] ?? null;
    }

    return typeof first === 'string' ? first : null;
}

export default function Home({
    cmsPage,
    canEditCms = false,
    featuredPosts = [],
    videoTestimonials = [],
    teamTeachers = [],
    demoCatalogs = { taxonomy: [], subjects: [] },
}) {
    const initial = useMemo(() => deepClone(cmsPage.content_blocks), [cmsPage.content_blocks]);
    const [blocks, setBlocks] = useState(initial);
    const [editMode, setEditMode] = useState(false);
    const [saving, setSaving] = useState(false);
    const [saveError, setSaveError] = useState(null);

    useEffect(() => {
        setBlocks(deepClone(cmsPage.content_blocks));
        setEditMode(false);
        setSaveError(null);
    }, [cmsPage.content_blocks]);

    const dirty = useMemo(() => JSON.stringify(blocks) !== JSON.stringify(initial), [blocks, initial]);

    function updateField(path, value) {
        setBlocks((current) => setByPath(current, path, value));
    }

    function save() {
        setSaving(true);
        setSaveError(null);
        router.put(
            '/admin/cms/front-pages/home',
            { content_blocks: blocks },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
                onSuccess: () => {
                    setEditMode(false);
                    setSaveError(null);
                },
                onError: (errors) => {
                    setSaveError(
                        firstValidationMessage(errors) ||
                            'Could not save changes. Please try again.',
                    );
                },
            },
        );
    }

    const imageUploadUrl = '/admin/cms/front-pages/home/image';

    return (
        <PublicLayout
            title={cmsPage.meta_title || cmsPage.title || 'Home'}
            description={cmsPage.meta_description}
        >
            <div className={editMode ? 'pb-28' : ''}>
                <HomeLayout
                    editMode={editMode}
                    blocks={blocks}
                    updateField={updateField}
                    imageUploadUrl={imageUploadUrl}
                    videoTestimonials={videoTestimonials}
                    teamTeachers={teamTeachers}
                    demoCatalogs={demoCatalogs}
                />

                {featuredPosts.length > 0 && (
                    <section className="border-t border-slate-200/80 bg-white">
                        <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                            <div className="flex items-end justify-between gap-4">
                                <div>
                                    <h2 className="font-display text-2xl font-semibold tracking-tight text-slate-900">
                                        Learning notes
                                    </h2>
                                    <p className="mt-1 text-sm text-slate-500">Guides and updates from the NMF team.</p>
                                </div>
                                <Link href="/blog" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                                    View all
                                </Link>
                            </div>
                            <div className="mt-6 grid gap-4 md:grid-cols-3">
                                {featuredPosts.map((post) => (
                                    <Link
                                        key={post.id}
                                        href={`/blog/${post.slug}`}
                                        className="rounded-2xl border border-slate-200 p-5 transition hover:border-amber-300"
                                    >
                                        <div className="font-display text-lg font-semibold text-slate-900">{post.title}</div>
                                        {post.excerpt && (
                                            <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-500">
                                                {post.excerpt}
                                            </p>
                                        )}
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </section>
                )}
            </div>

            {canEditCms && (
                <>
                    <button
                        type="button"
                        onClick={() => setEditMode((value) => !value)}
                        className={`fixed bottom-6 left-6 z-[100] flex h-14 w-14 items-center justify-center rounded-2xl shadow-[0_18px_40px_-18px_rgba(2,132,199,0.7)] transition ${
                            editMode
                                ? 'bg-amber-400 text-slate-950 hover:bg-amber-300'
                                : 'bg-slate-900 text-white hover:bg-slate-800'
                        }`}
                        title={editMode ? 'Exit edit mode' : 'Edit this page'}
                        aria-label={editMode ? 'Exit edit mode' : 'Edit this page'}
                    >
                        {editMode ? (
                            <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth="1.8" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        ) : (
                            <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" strokeWidth="1.8" stroke="currentColor">
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"
                                />
                            </svg>
                        )}
                    </button>

                    {editMode && saveError && (
                        <div
                            role="alert"
                            className="fixed bottom-24 left-1/2 z-[100] w-[min(92vw,28rem)] -translate-x-1/2 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 shadow-lg"
                        >
                            {saveError}
                        </div>
                    )}

                    {editMode && dirty && (
                        <button
                            type="button"
                            onClick={save}
                            disabled={saving}
                            className="fixed bottom-6 left-1/2 z-[100] flex -translate-x-1/2 items-center gap-2 rounded-2xl bg-cyan-400 px-5 py-3 text-sm font-semibold text-slate-950 shadow-[0_18px_40px_-16px_rgba(0,212,254,0.85)] transition hover:bg-cyan-300 disabled:opacity-60"
                        >
                            <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth="1.8" stroke="currentColor">
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                                />
                            </svg>
                            {saving ? 'Saving…' : 'Save changes'}
                        </button>
                    )}
                </>
            )}
        </PublicLayout>
    );
}
