import { useForm } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import PasswordInput from '../../Components/PasswordInput';
import { Field, PageHeader, Panel, PanelHeader, buttonClass, inputClass } from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

export default function Profile({ profile }) {
    const { data, setData, put, processing, errors } = useForm({
        name: profile.name ?? '',
        email: profile.email ?? '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();
        put('/admin/profile', {
            preserveScroll: true,
            onSuccess: () => {
                setData((current) => ({
                    ...current,
                    password: '',
                    password_confirmation: '',
                }));
            },
            onError: () => queueMicrotask(focusFirstFieldError)
        });
    };

    return (
        <AppLayout title="My profile">
            <PageHeader
                title="My profile"
                description="Update your admin name, email, and password. Super Admins are not listed in the Accounts directory."
            />

            <form onSubmit={submit} className="mx-auto max-w-xl">
                <Panel>
                    <PanelHeader
                        title="Account details"
                        description={profile.admin_role_label ? `Signed in as ${profile.admin_role_label}` : undefined}
                    />
                    <div className="space-y-4">
                        <Field label="Full name" error={errors.name}>
                            <input
                                className={inputClass}
                                value={data.name}
                                onChange={(event) => setData('name', event.target.value)}
                                required
                                autoComplete="name"
                            />
                        </Field>
                        <Field label="Email" error={errors.email}>
                            <input
                                className={inputClass}
                                type="email"
                                value={data.email}
                                onChange={(event) => setData('email', event.target.value)}
                                required
                                autoComplete="username"
                            />
                        </Field>
                        <Field label="New password (optional)" error={errors.password}>
                            <PasswordInput
                                className={inputClass}
                                value={data.password}
                                onChange={(event) => setData('password', event.target.value)}
                                autoComplete="new-password"
                                placeholder="Leave blank to keep current password"
                            />
                        </Field>
                        <Field label="Confirm new password" error={errors.password_confirmation}>
                            <PasswordInput
                                className={inputClass}
                                value={data.password_confirmation}
                                onChange={(event) => setData('password_confirmation', event.target.value)}
                                autoComplete="new-password"
                            />
                        </Field>
                        <button type="submit" className={buttonClass} disabled={processing}>
                            {processing ? 'Saving…' : 'Save profile'}
                        </button>
                    </div>
                </Panel>
            </form>
        </AppLayout>
    );
}
