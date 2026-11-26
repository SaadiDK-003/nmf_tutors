import { Form, Link } from '@inertiajs/react';
import { useRef } from 'react';
import AuthLayout from '../../Layouts/AuthLayout';
import RegistrationFormFields from '../../Components/RegistrationFormFields';
import { syncFieldErrorFromEvent } from '../../lib/clearFormFieldError';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { buttonClass } from '../../Components/ui';

export default function RegisterStudent({ fields = [], catalogs = {} }) {
    return (
        <AuthLayout
            title="Student registration"
            heading="Learn with NMF"
            subheading="Submit your details for admin review. Approved students unlock the student portal."
            wide
        >
            <Form
                action="/register/student"
                method="post"
                encType="multipart/form-data"
                className="space-y-4"
                noValidate
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}
            >
                {({ errors, processing, clearErrors, setError }) => (
                    <RegisterStudentFormBody
                        errors={errors}
                        processing={processing}
                        clearErrors={clearErrors}
                        setError={setError}
                        fields={fields}
                        catalogs={catalogs}
                    />
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-slate-500">
                Already approved?{' '}
                <Link href="/login" className="font-semibold text-sky-600 hover:text-sky-700">
                    Sign in
                </Link>
            </p>
        </AuthLayout>
    );
}

function RegisterStudentFormBody({ errors, processing, clearErrors, setError, fields, catalogs }) {
    const liveRef = useRef(false);
    if (errors && Object.keys(errors).length > 0) {
        liveRef.current = true;
    }
    const liveValidation = liveRef.current;

    const syncField = (event) =>
        syncFieldErrorFromEvent({ clearErrors, setError, errors, live: liveValidation }, event);

    const errorEntries = Object.entries(errors || {});

    return (
        <>
            {errorEntries.length > 0 ? (
                <div
                    role="alert"
                    className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900"
                >
                    <p className="font-semibold">Please fix the highlighted fields below and submit again.</p>
                </div>
            ) : null}
            <div
                className="grid min-w-0 items-start gap-x-4 gap-y-5 sm:grid-cols-2"
                onInput={syncField}
                onChange={syncField}
            >
                <RegistrationFormFields
                    fields={fields}
                    errors={errors}
                    clearErrors={clearErrors}
                    setError={setError}
                    liveValidation={liveValidation}
                    catalogs={catalogs}
                    role="student"
                />
            </div>

            <button className={`${buttonClass} w-full py-3.5`} disabled={processing}>
                {processing ? 'Submitting…' : 'Submit Student Application'}
            </button>
        </>
    );
}
