import { Form, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AuthLayout from '../../Layouts/AuthLayout';
import PasswordInput from '../../Components/PasswordInput';
import { buttonClass, Field, inputClass, secondaryButtonClass } from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

const DEMO_PASSWORD = 'password';

const DEMO_ACCOUNTS = [
    { email: 'admin@nmf.test', role: 'Super Admin', tone: 'sky' },
    { email: 'support@nmf.test', role: 'Support', tone: 'amber' },
    { email: 'teacher@nmf.test', role: 'Teacher', tone: 'cyan' },
    { email: 'student@nmf.test', role: 'Student', tone: 'emerald' },
];

const toneClass = {
    sky: 'bg-sky-100 text-sky-800',
    amber: 'bg-amber-100 text-amber-800',
    cyan: 'bg-cyan-100 text-cyan-800',
    emerald: 'bg-emerald-100 text-emerald-800',
};

const ROLE_LABELS = {
    teacher: 'Teacher application',
    student: 'Student registration',
};

function sanitizeEmail(value) {
    return String(value ?? '').replace(/\s+/g, '');
}

export default function Login({ showDemoLogins = false, email: prefillEmail = '' }) {
    const { flash, features } = usePage().props;
    const [email, setEmail] = useState(() => sanitizeEmail(prefillEmail || ''));
    const [password, setPassword] = useState('');
    const applicationReceived = flash?.application_received;
    const showStatusBanner = flash?.status && !applicationReceived;
    const passwordAutoFocus = Boolean(prefillEmail);

    function fillDemo(account) {
        setEmail(sanitizeEmail(account.email));
        setPassword(DEMO_PASSWORD);
    }

    return (
        <AuthLayout title="Sign In">
            {applicationReceived && (
                <div
                    role="status"
                    className="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-5 text-emerald-950 sm:px-5"
                >
                    <div className="grid gap-4">
                        <div className="flex items-center gap-3">
                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                <svg
                                    className="h-5 w-5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    aria-hidden
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"
                                    />
                                </svg>
                            </span>
                            {ROLE_LABELS[applicationReceived.role] && (
                                <p className="text-xs font-semibold uppercase tracking-wide text-emerald-700/80">
                                    {ROLE_LABELS[applicationReceived.role]}
                                </p>
                            )}
                        </div>

                        <div className="min-w-0">
                            <h2 className="text-base font-semibold text-emerald-950 sm:text-lg">
                                {applicationReceived.title}
                            </h2>
                            {Array.isArray(applicationReceived.steps) && applicationReceived.steps.length > 0 && (
                                <ul className="mt-3 space-y-1.5 text-sm text-emerald-900/90">
                                    {applicationReceived.steps.map((step) => (
                                        <li key={step} className="flex gap-2">
                                            <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500" aria-hidden />
                                            <span>{step}</span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <Link
                                href="/"
                                className="mt-4 inline-flex min-h-10 items-center text-sm font-medium text-emerald-800 underline-offset-2 hover:underline"
                            >
                                Back to home
                            </Link>
                        </div>
                    </div>
                </div>
            )}

            {showStatusBanner && (
                <div className="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
                    {flash.status}
                </div>
            )}

            {applicationReceived && (
                <p className="mb-4 text-sm text-slate-500">
                    Already approved? Sign in below. New applicants should wait for approval first.
                </p>
            )}

            <Form action="/login" method="post" className="space-y-4" options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                {({ errors, processing }) => {
                    const formError = errors.email || errors.password;

                    return (
                        <>
                            <Field label="Email address">
                                <input
                                    className={inputClass}
                                    type="email"
                                    name="email"
                                    value={email}
                                    onChange={(event) => setEmail(sanitizeEmail(event.target.value))}
                                    placeholder="you@example.com"
                                    autoComplete="username"
                                    required
                                    aria-invalid={errors.email ? 'true' : undefined}
                                />
                            </Field>
                            <Field label="Password">
                                <PasswordInput
                                    className={inputClass}
                                    name="password"
                                    value={password}
                                    onChange={(event) => setPassword(event.target.value)}
                                    placeholder="••••••••"
                                    autoComplete="current-password"
                                    required
                                    autoFocus={passwordAutoFocus || undefined}
                                    aria-invalid={errors.password ? 'true' : undefined}
                                />
                            </Field>

                            <div className="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                                <label className="flex min-h-11 cursor-pointer select-none items-center gap-3 text-sm text-slate-600">
                                    <input
                                        type="checkbox"
                                        name="remember"
                                        value="1"
                                        className="h-5 w-5 rounded border-slate-300 text-sky-600 focus:ring-sky-500/20"
                                    />
                                    <span>Remember me</span>
                                </label>
                                <Link
                                    href="/forgot-password"
                                    className="inline-flex min-h-11 items-center text-sm font-medium text-sky-600 transition hover:text-sky-700"
                                >
                                    Forgot password?
                                </Link>
                            </div>

                            <button className={`${buttonClass} mt-1 w-full py-3.5`} disabled={processing}>
                                {processing ? 'Signing in…' : 'Sign in'}
                            </button>

                            {formError && (
                                <div
                                    role="alert"
                                    className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800"
                                >
                                    {formError}
                                </div>
                            )}
                        </>
                    );
                }}
            </Form>

            {features?.phase3 && (
                <div className="mt-8 border-t border-slate-200 pt-6">
                    <p className="text-center text-sm font-medium text-slate-700">Don&apos;t have an account?</p>
                    <div className="mt-4 grid gap-3">
                        <Link href="/register/student" className={`${buttonClass} w-full py-3.5`}>
                            Register as a student
                        </Link>
                        <Link href="/register/teacher" className={`${secondaryButtonClass} w-full py-3.5`}>
                            Apply as a teacher
                        </Link>
                    </div>
                </div>
            )}

            {showDemoLogins ? (
                <div className="mt-8 rounded-2xl border border-amber-200 bg-amber-50/80 p-4">
                    <div className="mb-1 text-sm font-semibold text-amber-900">Local test mode</div>
                    <p className="mb-3 text-xs text-amber-800/80">
                        Demo accounts for local QA only — never shown on production.
                    </p>
                    <div className="grid gap-3">
                        {DEMO_ACCOUNTS.map((account) => {
                            const selected = email === account.email;

                            return (
                                <button
                                    key={account.email}
                                    type="button"
                                    onClick={() => fillDemo(account)}
                                    className={`flex min-h-14 w-full flex-col items-start justify-center gap-1 rounded-xl border px-4 py-3 text-left transition active:scale-[0.99] sm:flex-row sm:items-center sm:justify-between ${
                                        selected
                                            ? 'border-amber-300 bg-white ring-1 ring-amber-200'
                                            : 'border-amber-100 bg-white hover:border-amber-200'
                                    }`}
                                >
                                    <span
                                        className={`rounded-full px-2.5 py-1 text-xs font-semibold ${toneClass[account.tone]}`}
                                    >
                                        {account.role}
                                    </span>
                                    <span className="font-mono text-sm text-slate-700">{account.email}</span>
                                </button>
                            );
                        })}
                    </div>
                    <div className="mt-3 text-center text-xs text-amber-900/70">
                        Password: <span className="font-mono font-semibold text-slate-800">{DEMO_PASSWORD}</span>
                    </div>
                </div>
            ) : null}
        </AuthLayout>
    );
}
