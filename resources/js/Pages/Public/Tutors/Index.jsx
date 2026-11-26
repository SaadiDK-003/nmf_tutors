import { Form, Link, router } from '@inertiajs/react';
import PublicLayout from '../../../Layouts/PublicLayout';
import { focusFirstFieldError } from '../../../lib/focusFirstFieldError';
import { Field, buttonClass, inputClass } from '../../../Components/ui';

export default function Index({ tutors = [], filters = {}, subjects = [] }) {
    return (
        <PublicLayout title="Tutors" description="Browse NMF Tutors and request enrollment.">
            <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <h1 className="font-display text-4xl font-semibold tracking-tight text-slate-900">Find a tutor</h1>
                <p className="mt-3 max-w-2xl text-slate-500">
                    Browse approved teachers, filter by subject, and send an enrollment request. Our team will follow up to match you.
                </p>

                <form
                    className="mt-8 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_180px_auto]"
                    onSubmit={(e) => {
                        e.preventDefault();
                        const data = new FormData(e.currentTarget);
                        router.get('/tutors', {
                            q: data.get('q') || '',
                            subject: data.get('subject') || '',
                        }, { preserveState: true });
                    }}
                >
                    <input className={inputClass} name="q" defaultValue={filters.q || ''} placeholder="Search name or subject" />
                    <select className={inputClass} name="subject" defaultValue={filters.subject || ''}>
                        <option value="">All subjects</option>
                        {subjects.map((subject) => {
                            const value = typeof subject === 'string' ? subject : subject.value;
                            const label = typeof subject === 'string' ? subject : subject.label;

                            return (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            );
                        })}
                    </select>
                    <button className={buttonClass} type="submit">
                        Filter
                    </button>
                </form>

                <div className="mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {tutors.map((tutor) => (
                        <Link
                            key={tutor.id}
                            href={`/tutors/${tutor.id}`}
                            className="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-sky-300 hover:shadow-[0_18px_40px_-28px_rgba(2,132,199,0.45)]"
                        >
                            <div className="font-display text-xl font-semibold text-slate-900">{tutor.name}</div>
                            <div className="mt-2 text-sm font-medium text-sky-700">{tutor.subjects || 'Subjects coming soon'}</div>
                            <p className="mt-3 line-clamp-3 text-sm text-slate-500">{tutor.experience || tutor.qualifications}</p>
                        </Link>
                    ))}
                    {tutors.length === 0 && (
                        <div className="col-span-full rounded-2xl border border-dashed border-slate-200 bg-white px-4 py-12 text-center text-sm text-slate-500">
                            No tutors match this filter yet.
                        </div>
                    )}
                </div>

                <div className="mt-12 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                    <h2 className="font-display text-2xl font-semibold text-slate-900">General enrollment request</h2>
                    <p className="mt-2 text-sm text-slate-500">Not sure who to pick? Send a general request and we will help match you.</p>
                    <Form
                        action="/tutors/enroll"
                        method="post"
                        className="mt-6 grid gap-4 sm:grid-cols-2"
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}
                    >
                        {({ errors, processing }) => (
                            <>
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
                                    <input className={inputClass} name="preferred_subject" />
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
