import { Form, Link } from '@inertiajs/react';
import PublicLayout from '../../../Layouts/PublicLayout';
import { focusFirstFieldError } from '../../../lib/focusFirstFieldError';
import { Field, buttonClass, inputClass } from '../../../Components/ui';

export default function Show({ tutor }) {
    return (
        <PublicLayout title={tutor.name} description={`${tutor.name} — ${tutor.subjects || 'NMF Tutor'}`}>
            <div className="mx-auto max-w-4xl px-4 py-14 sm:px-6">
                <Link href="/tutors" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                    ← All tutors
                </Link>
                <h1 className="mt-4 font-display text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl">{tutor.name}</h1>
                <p className="mt-3 text-lg font-medium text-sky-700">{tutor.subjects}</p>

                <div className="mt-10 grid gap-6 md:grid-cols-2">
                    {[
                        ['Qualifications', tutor.qualifications],
                        ['Experience', tutor.experience],
                        ['Availability', tutor.availability],
                    ].map(([label, value]) => (
                        <div key={label} className="rounded-2xl border border-slate-200 bg-white p-5">
                            <div className="text-xs font-semibold uppercase tracking-wide text-slate-400">{label}</div>
                            <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-700">{value || '—'}</p>
                        </div>
                    ))}
                </div>

                <div className="mt-10 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                    <h2 className="font-display text-2xl font-semibold text-slate-900">Request enrollment</h2>
                    <p className="mt-2 text-sm text-slate-500">Send a request for {tutor.name}. Our team will follow up to confirm enrollment.</p>
                    <Form
                        action="/tutors/enroll"
                        method="post"
                        className="mt-6 grid gap-4 sm:grid-cols-2"
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}
                    >
                        {({ errors, processing }) => (
                            <>
                                <input type="hidden" name="teacher_id" value={tutor.id} />
                                <Field label="Student name" error={errors.student_name}>
                                    <input className={inputClass} name="student_name" required />
                                </Field>
                                <Field label="Contact name" error={errors.contact_name}>
                                    <input className={inputClass} name="contact_name" />
                                </Field>
                                <Field label="Email" error={errors.email}>
                                    <input className={inputClass} type="email" name="email" required />
                                </Field>
                                <Field label="Phone" error={errors.phone}>
                                    <input className={inputClass} name="phone" />
                                </Field>
                                <Field label="Preferred subject" error={errors.preferred_subject}>
                                    <input className={inputClass} name="preferred_subject" defaultValue={tutor.subjects || ''} />
                                </Field>
                                <div className="sm:col-span-2">
                                    <Field label="Message" error={errors.message}>
                                        <textarea className={inputClass} name="message" rows={4} />
                                    </Field>
                                </div>
                                <div className="sm:col-span-2">
                                    <button className={buttonClass} disabled={processing}>
                                        {processing ? 'Sending…' : 'Submit request'}
                                    </button>
                                </div>
                            </>
                        )}
                    </Form>
                </div>
            </div>
        </PublicLayout>
    );
}
