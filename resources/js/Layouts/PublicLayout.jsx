import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import FlashToast from '../Components/FlashToast';
import SignupChoiceModal from '../Components/SignupChoiceModal';
import WhatsAppFloat from '../Components/WhatsAppFloat';
import { sameOriginAsset } from '../lib/brandAssets';

const fixedLinks = [
    { label: 'FAQs', href: '/faqs', minPhase: 2 },
    { label: 'Blog', href: '/blog', minPhase: 2 },
    { label: 'Contact', href: '/contact', minPhase: 2 },
];

export default function PublicLayout({ title, description, children }) {
    const { brand, publicNav = [], auth, features } = usePage().props;
    const [open, setOpen] = useState(false);
    const [signupOpen, setSignupOpen] = useState(false);
    const phase = features?.phase ?? 1;
    const logoUrl = sameOriginAsset(brand.logo_url, '/logo.webp');
    const faviconUrl = sameOriginAsset(brand.favicon_url, '/favicon.png');
    const nav = [
        { label: 'Home', href: '/' },
        ...publicNav,
        ...fixedLinks.filter((item) => phase >= (item.minPhase ?? 2)),
    ];
    const studentRegisterHref = phase >= 3 ? '/register/student' : '/contact';
    const teacherRegisterHref = phase >= 3 ? '/register/teacher' : '/contact';
    const openSignup = () => {
        setOpen(false);
        setSignupOpen(true);
    };

    return (
        <div className="flex min-h-screen flex-col bg-[#f3f6fb] text-slate-900">
            <Head title={title || brand.site_name}>
                {description && <meta name="description" content={description} />}
                <link rel="icon" href={faviconUrl} />
            </Head>

            <header className="sticky top-0 z-40 border-b border-white/10 bg-[#070c18]/95 backdrop-blur-md">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                    <Link
                        href="/"
                        preserveState={false}
                        preserveScroll={false}
                        className="flex items-center gap-3"
                        aria-label={`${brand.site_name} home`}
                    >
                        <img
                            src={logoUrl}
                            alt={brand.site_name}
                            className="h-10 w-auto max-w-[10rem] object-contain sm:max-w-[12rem]"
                        />
                    </Link>

                    <nav className="hidden items-center gap-1 lg:flex">
                        {nav.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                preserveState={false}
                                className="rounded-lg px-3 py-2 text-sm font-medium text-slate-300 transition hover:bg-white/10 hover:text-white"
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        {auth?.user ? (
                            <Link
                                href="/dashboard"
                                className="rounded-xl bg-cyan-400 px-3.5 py-2 text-sm font-semibold text-slate-950 transition hover:bg-cyan-300"
                            >
                                Portal
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href="/login"
                                    className="rounded-xl bg-cyan-400 px-3.5 py-2 text-sm font-semibold text-slate-950 transition hover:bg-cyan-300"
                                >
                                    Sign in
                                </Link>
                                <button
                                    type="button"
                                    onClick={openSignup}
                                    className="rounded-xl border border-white/30 bg-white/10 px-3.5 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/15"
                                >
                                    Sign up
                                </button>
                            </>
                        )}
                        <button
                            type="button"
                            className="rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden"
                            onClick={() => setOpen((v) => !v)}
                            aria-label="Toggle menu"
                        >
                            <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor">
                                {open ? (
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                                ) : (
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                                )}
                            </svg>
                        </button>
                    </div>
                </div>

                {open && (
                    <div className="border-t border-white/10 bg-[#0b132b] px-4 py-3 lg:hidden">
                        <div className="flex flex-col gap-1">
                            {nav.map((item) => (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    preserveState={false}
                                    onClick={() => setOpen(false)}
                                    className="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-200 hover:bg-white/10 hover:text-white"
                                >
                                    {item.label}
                                </Link>
                            ))}
                            {!auth?.user ? (
                                <button
                                    type="button"
                                    onClick={openSignup}
                                    className="rounded-lg px-3 py-2.5 text-left text-sm font-medium text-slate-200 hover:bg-white/10 hover:text-white"
                                >
                                    Sign up
                                </button>
                            ) : null}
                        </div>
                    </div>
                )}
            </header>

            <SignupChoiceModal
                open={signupOpen}
                onClose={() => setSignupOpen(false)}
                studentHref={studentRegisterHref}
                teacherHref={teacherRegisterHref}
            />

            <FlashToast />

            <main className="flex-1">{children}</main>

            <footer className="mt-auto border-t border-white/10 bg-[#070c18] text-slate-300">
                <div className="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <Link
                            href="/"
                            preserveState={false}
                            preserveScroll={false}
                            className="inline-block"
                            aria-label={`${brand.site_name} home`}
                        >
                            <img
                                src={logoUrl}
                                alt={brand.site_name}
                                className="h-10 w-auto max-w-[10rem] object-contain sm:max-w-[12rem]"
                            />
                        </Link>
                        <p className="mt-3 max-w-xs text-sm text-slate-400">
                            {brand.tagline || 'Live tutoring with clear schedules and focused learning.'}
                        </p>
                    </div>
                    <div>
                        <div className="text-sm font-semibold text-white">Quick links</div>
                        <div className="mt-3 flex flex-col gap-2 text-sm text-slate-400">
                            {nav.slice(0, 6).map((item) => (
                                <Link key={item.href} href={item.href} className="hover:text-cyan-300">
                                    {item.label}
                                </Link>
                            ))}
                        </div>
                    </div>
                    <div>
                        <div className="text-sm font-semibold text-white">FAQs & policies</div>
                        <div className="mt-3 flex flex-col gap-2 text-sm text-slate-400">
                            <Link href="/faqs" className="hover:text-cyan-300">
                                FAQs
                            </Link>
                            <Link href="/pages/policies" className="hover:text-cyan-300">
                                Policies
                            </Link>
                            <Link href="/pages/privacy" className="hover:text-cyan-300">
                                Privacy
                            </Link>
                            <Link href="/pages/terms" className="hover:text-cyan-300">
                                Terms
                            </Link>
                        </div>
                    </div>
                    <div>
                        <div className="text-sm font-semibold text-white">Contact & portal</div>
                        <div className="mt-3 flex flex-col gap-2 text-sm text-slate-400">
                            <Link href="/contact" className="hover:text-cyan-300">
                                Contact us
                            </Link>
                            {brand.support_email && (
                                <a href={`mailto:${brand.support_email}`} className="hover:text-cyan-300">
                                    {brand.support_email}
                                </a>
                            )}
                            {auth?.user ? (
                                <Link href="/dashboard" className="hover:text-cyan-300">
                                    Go to portal
                                </Link>
                            ) : (
                                <Link href="/login" className="hover:text-cyan-300">
                                    Sign in
                                </Link>
                            )}
                            {phase >= 3 && !auth?.user && (
                                <>
                                    <Link href="/register/student" className="hover:text-cyan-300">
                                        Student registration
                                    </Link>
                                    <Link href="/register/teacher" className="hover:text-cyan-300">
                                        Teacher registration
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>
                </div>
                <div className="border-t border-white/10 px-4 py-4 text-center text-xs text-slate-500">
                    © {new Date().getFullYear()} {brand.site_name}
                    {brand.footer_text ? ` · ${brand.footer_text}` : ''}
                </div>
            </footer>

            <WhatsAppFloat
                enabled={Boolean(brand.whatsapp_enabled)}
                phone={brand.whatsapp_phone}
                position={brand.whatsapp_position}
                hoverText={brand.whatsapp_hover_text}
                defaultMessage={brand.whatsapp_default_message}
            />
        </div>
    );
}
