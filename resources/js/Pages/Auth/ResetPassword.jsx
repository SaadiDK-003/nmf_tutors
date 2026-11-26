import { Form, Link } from '@inertiajs/react';
import AuthLayout from '../../Layouts/AuthLayout';
import PasswordInput from '../../Components/PasswordInput';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { buttonClass, Field, inputClass } from '../../Components/ui';

export default function ResetPassword({ email, token }) {
    return (
        <AuthLayout
            title="Set New Password"
            heading="Choose a new password"
            subheading="Create a strong password for your account"
        >
            <Form
                action="/reset-password"
                method="post"
                className="space-y-4"
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />
                        <Field label="Email address" error={errors.email}>
                            <input className={inputClass} type="email" name="email" defaultValue={email} required />
                        </Field>
                        <Field label="New password" error={errors.password}>
                            <PasswordInput
                                className={inputClass}
                                name="password"
                                placeholder="••••••••"
                                required
                                autoComplete="new-password"
                            />
                        </Field>
                        <Field label="Confirm new password" error={errors.password_confirmation}>
                            <PasswordInput
                                className={inputClass}
                                name="password_confirmation"
                                placeholder="••••••••"
                                required
                                autoComplete="new-password"
                            />
                        </Field>
                        <button className={`${buttonClass} mt-2 w-full py-3`} disabled={processing}>
                            {processing ? 'Saving…' : 'Update password'}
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
