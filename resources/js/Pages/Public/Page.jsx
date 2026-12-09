import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import PublicLayout from '../../Layouts/PublicLayout';

export default function Page() {
    // Read from usePage() so client-side visits always get the latest CMS payload
    // (avoids a prop named `page` colliding with Inertia's page object).
    const { cmsPage } = usePage().props;
    const reloaded = useRef(false);

    useEffect(() => {
        if (cmsPage?.title || reloaded.current) {
            return;
        }

        reloaded.current = true;
        router.reload({ only: ['cmsPage'] });
    }, [cmsPage]);

    if (!cmsPage?.title) {
        return (
            <PublicLayout title="Loading page">
                <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                    <h1 className="font-display text-4xl font-semibold tracking-tight text-slate-900">Loading…</h1>
                    <p className="mt-4 text-slate-600">Refreshing this page content. If it stays blank, use the link below.</p>
                    <div className="mt-6 flex flex-wrap gap-4">
                        <button
                            type="button"
                            onClick={() => window.location.reload()}
                            className="inline-flex text-sm font-semibold text-sky-700 hover:text-sky-800"
                        >
                            Reload
                        </button>
                        <Link href="/" className="inline-flex text-sm font-semibold text-sky-700 hover:text-sky-800">
                            ← Back to home
                        </Link>
                    </div>
                </div>
            </PublicLayout>
        );
    }

    return (
        <PublicLayout title={cmsPage.meta_title || cmsPage.title} description={cmsPage.meta_description || cmsPage.excerpt}>
            <article key={cmsPage.slug} className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                <h1 className="font-display text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl">{cmsPage.title}</h1>
                {cmsPage.excerpt && <p className="mt-4 text-lg text-slate-500">{cmsPage.excerpt}</p>}
                <div
                    className="prose-nmf mt-10 space-y-4 text-[15px] leading-7 text-slate-700 [&_a]:text-sky-700 [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h2]:text-slate-900 [&_h3]:font-display [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:tracking-tight [&_h3]:text-slate-900 [&_li]:ml-5 [&_ol]:list-decimal [&_strong]:text-slate-900 [&_ul]:list-disc"
                    dangerouslySetInnerHTML={{ __html: cmsPage.body || '' }}
                />
            </article>
        </PublicLayout>
    );
}
