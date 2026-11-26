import { Form, usePage } from '@inertiajs/react';
import PublicLayout from '../../Layouts/PublicLayout';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { Field, inputClass, buttonClass } from '../../Components/ui';

export default function Contact() {
    const { brand } = usePage().props;

    return (
        <PublicLayout title="Contact" description="Reach NMF Tutors support.">
            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2">
                <div>
                    <h1 className="font-display text-4xl font-semibold tracking-tight text-slate-900">Contact</h1>
                    <p className="mt-3 max-w-md text-slate-500">
                        Questions about enrollment, schedules, or accounts? Send a message and the team will follow up.
                    </p>
                    {brand.support_email && (
                        <p className="mt-6 text-sm text-slate-600">
                            Or email{' '}
                            <a className="font-semibold text-sky-700" href={`mailto:${brand.support_email}`}>
                                {brand.support_email}
                            </a>
                        </p>
                    )}
                </div>

                <Form
                    action="/contact"
                    method="post"
                    className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
                    options={{ preserveScroll: true }}
                    onError={() => queueMicrotask(focusFirstFieldError)}
                >
                    {({ errors, processing }) => (
                        <div className="space-y-4">
                            <Field label="Name" error={errors.name}>
                                <input className={inputClass} name="name" required />
                            </Field>
                            <Field label="Email" error={errors.email}>
                                <input className={inputClass} type="email" name="email" required />
                            </Field>
                            <Field label="Subject" error={errors.subject}>
                                <input className={inputClass} name="subject" />
                            </Field>
                            <Field label="Message" error={errors.message}>
                                <textarea className={inputClass} name="message" rows={5} required />
                            </Field>
                            <button className={`${buttonClass} w-full`} disabled={processing}>
                                {processing ? 'Sending…' : 'Send message'}
                            </button>
                        </div>
                    )}
                </Form>
            </div>
        </PublicLayout>
    );
}
