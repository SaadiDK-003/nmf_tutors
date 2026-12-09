import { Link } from '@inertiajs/react';
import PublicLayout from '../../../Layouts/PublicLayout';

export default function Show({ post }) {
    return (
        <PublicLayout title={post.meta_title || post.title} description={post.meta_description || post.excerpt}>
            <article className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                <Link href="/blog" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                    ← All articles
                </Link>
                <h1 className="mt-4 font-display text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl">{post.title}</h1>
                <div className="mt-3 flex flex-wrap gap-3 text-sm text-slate-500">
                    {post.published_at && <span>{new Date(post.published_at).toLocaleDateString()}</span>}
                    {post.author?.name && <span>by {post.author.name}</span>}
                </div>
                {post.excerpt && <p className="mt-5 text-lg text-slate-500">{post.excerpt}</p>}
                <div
                    className="mt-10 space-y-4 text-[15px] leading-7 text-slate-700 [&_a]:text-sky-700 [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:tracking-tight [&_h2]:text-slate-900 [&_h3]:font-display [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:tracking-tight [&_h3]:text-slate-900 [&_li]:ml-5 [&_ol]:list-decimal [&_strong]:text-slate-900 [&_ul]:list-disc"
                    dangerouslySetInnerHTML={{ __html: post.body || '' }}
                />
            </article>
        </PublicLayout>
    );
}
