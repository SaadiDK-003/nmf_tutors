import { Link } from '@inertiajs/react';
import PublicLayout from '../../../Layouts/PublicLayout';

export default function Index({ posts }) {
    const items = posts.data ?? posts;

    return (
        <PublicLayout title="Blog" description="Learning resources and updates from NMF Tutors.">
            <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <h1 className="font-display text-4xl font-semibold tracking-tight text-slate-900">Learning resources</h1>
                <p className="mt-3 max-w-2xl text-slate-500">Articles and guides for students, families, and tutors.</p>
                <div className="mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {items.map((post) => (
                        <Link
                            key={post.id}
                            href={`/blog/${post.slug}`}
                            className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-sky-300"
                        >
                            <div className="font-display text-xl font-semibold text-slate-900">{post.title}</div>
                            {post.published_at && (
                                <div className="mt-2 text-xs font-medium text-slate-400">
                                    {new Date(post.published_at).toLocaleDateString()}
                                </div>
                            )}
                            <p className="mt-3 text-sm text-slate-500">{post.excerpt}</p>
                        </Link>
                    ))}
                </div>
            </div>
        </PublicLayout>
    );
}
