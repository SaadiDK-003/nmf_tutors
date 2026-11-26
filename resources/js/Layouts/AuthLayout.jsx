import { Head, Link, usePage } from '@inertiajs/react';
import { sameOriginAsset } from '../lib/brandAssets';

export default function AuthLayout({ title, heading, subheading, children, wide = false }) {
    const { brand } = usePage().props;
    const logoUrl = sameOriginAsset(brand.logo_url, '/logo.webp');
    const faviconUrl = sameOriginAsset(brand.favicon_url, '/favicon.png');
    const resolvedHeading = heading ?? brand.login_heading ?? 'Welcome back';
    const resolvedSubheading = subheading ?? brand.login_subheading ?? 'Sign in to your classes, timetable, and alerts';

    return (
        <div className="auth-mesh relative min-h-screen overflow-x-hidden px-4 py-10 sm:px-6 lg:px-8">
            <Head title={title ? `${title} · ${brand.site_name}` : brand.site_name}>
                <link rel="icon" href={faviconUrl} />
                <link rel="apple-touch-icon" href={faviconUrl} />
            </Head>

            <div className="pointer-events-none absolute inset-0 surface-grid opacity-20" />
            <div className="pointer-events-none absolute -left-24 top-24 h-64 w-64 rounded-full bg-cyan-400/10 blur-3xl" />
            <div className="pointer-events-none absolute -right-16 bottom-10 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl" />

            <div
                className={`relative mx-auto flex min-h-[calc(100vh-5rem)] flex-col ${
                    wide ? 'max-w-4xl justify-start' : 'max-w-md justify-center'
                }`}
            >
                <div className="mb-8 text-center">
                    <Link
                        href="/"
                        preserveState={false}
                        preserveScroll={false}
                        className="mx-auto inline-flex items-center justify-center rounded-2xl border border-white/10 bg-white/5 p-4 shadow-[0_20px_60px_-30px_rgba(0,0,0,0.8)] backdrop-blur-md transition hover:border-white/20 hover:bg-white/10"
                        aria-label={`${brand.site_name} home`}
                    >
                        <img src={logoUrl} alt={brand.site_name} className="h-14 w-auto max-w-[14rem] object-contain sm:h-16" />
                    </Link>
                    <h1 className="mt-6 font-display text-3xl font-semibold tracking-tight text-white">{resolvedHeading}</h1>
                    {resolvedSubheading && <p className="mt-2 text-sm text-slate-300">{resolvedSubheading}</p>}
                    <Link
                        href="/"
                        preserveState={false}
                        preserveScroll={false}
                        className="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-cyan-300 transition hover:text-cyan-200"
                    >
                        <span aria-hidden>←</span>
                        Back to home
                    </Link>
                </div>

                <div className="fade-in rounded-3xl border border-white/10 bg-white p-6 shadow-[0_30px_80px_-40px_rgba(0,0,0,0.85)] sm:p-8">
                    {children}
                </div>

                <div className="mt-8 text-center text-xs text-slate-400">
                    © {new Date().getFullYear()} {brand.site_name}
                    <span className="mx-2 text-slate-600">·</span>
                    <Link href="/" className="text-slate-300 transition hover:text-white">
                        Website
                    </Link>
                    <span className="mx-2 text-slate-600">·</span>
                    <Link href="/login" className="text-slate-300 transition hover:text-white">
                        Portal sign in
                    </Link>
                </div>
            </div>
        </div>
    );
}
