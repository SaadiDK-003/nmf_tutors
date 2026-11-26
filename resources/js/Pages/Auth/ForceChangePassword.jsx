import { Form, Head, usePage } from '@inertiajs/react';
import { sameOriginAsset } from '../../lib/brandAssets';
import PasswordInput from '../../Components/PasswordInput';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { buttonClass, Field, inputClass } from '../../Components/ui';

export default function ForceChangePassword() {
    const { brand } = usePage().props;
    const logoUrl = sameOriginAsset(brand.logo_url, '/logo.webp');
    const faviconUrl = sameOriginAsset(brand.favicon_url, '/favicon.png');

    return (
        <div className="auth-mesh relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6">
            <Head title={`Welcome · ${brand.site_name}`}>
                <link rel="icon" href={faviconUrl} />
                <link rel="apple-touch-icon" href={faviconUrl} />
            </Head>

            <div className="pointer-events-none absolute inset-0 bg-slate-950/55" aria-hidden />
            <div className="pointer-events-none absolute inset-0 surface-grid opacity-15" aria-hidden />

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="welcome-password-title"
                className="fade-in relative z-10 w-full max-w-md rounded-3xl border border-white/15 bg-white p-6 shadow-[0_30px_80px_-40px_rgba(0,0,0,0.85)] sm:p-8"
            >
                <div className="mb-6 text-center">
                    <img src={logoUrl} alt={brand.site_name} className="mx-auto h-12 w-auto max-w-[12rem] object-contain" />
                    <h1 id="welcome-password-title" className="mt-5 font-display text-2xl font-semibold tracking-tight text-slate-900">
                        Welcome — choose your password
                    </h1>
                    <p className="mt-2 text-sm leading-relaxed text-slate-500">
                        Your account is ready. Set a password you will use from now on.
                    </p>
                </div>

                <Form
                    action="/force-change-password"
                    method="post"
                    className="space-y-4"
                    options={{ preserveScroll: true }}
                    onError={() => queueMicrotask(focusFirstFieldError)}
                >
                    {({ errors, processing }) => (
                        <>
                            <Field label="New password" error={errors.password}>
                                <PasswordInput
                                    className={inputClass}
                                    name="password"
                                    placeholder="••••••••"
                                    required
                                    autoComplete="new-password"
                                    autoFocus
                                />
                            </Field>
                            <Field label="Confirm password" error={errors.password_confirmation}>
                                <PasswordInput
                                    className={inputClass}
                                    name="password_confirmation"
                                    placeholder="••••••••"
                                    required
                                    autoComplete="new-password"
                                />
                            </Field>
                            <button className={`${buttonClass} mt-2 w-full py-3`} disabled={processing}>
                                {processing ? 'Saving…' : 'Continue to portal'}
                            </button>
                        </>
                    )}
                </Form>
            </div>
        </div>
    );
}
