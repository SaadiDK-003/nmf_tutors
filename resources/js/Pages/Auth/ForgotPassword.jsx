import { Form, Link } from '@inertiajs/react';
import AuthLayout from '../../Layouts/AuthLayout';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { buttonClass, Field, inputClass } from '../../Components/ui';

export default function ForgotPassword({ status }) {
    return (
        <AuthLayout title="Reset Password" heading="Reset access" subheading="We'll email a secure link to reset your password">
            {status && (
                <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {status}
                </div>
            )}

            <Form
                action="/forgot-password"
                method="post"
                className="space-y-4"
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}
            >
                {({ errors, processing }) => (
                    <>
                        <Field label="Account email" error={errors.email}>
                            <input
                                className={inputClass}
                                type="email"
                                name="email"
                                placeholder="you@example.com"
                                required
                                autoFocus
                            />
                        </Field>
                        <button className={`${buttonClass} mt-2 w-full py-3`} disabled={processing}>
                            {processing ? 'Sending link…' : 'Email reset link'}
                        </button>
                    </>
                )}
            </Form>

            <div className="mt-5 text-center">
                <Link href="/login" className="text-sm font-semibold text-sky-600 transition hover:text-sky-700">
                    Back to sign in
                </Link>
            </div>
        </AuthLayout>
    );
}
