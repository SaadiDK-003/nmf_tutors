import { Form, Link } from '@inertiajs/react';
import { useRef, useState } from 'react';
import AuthLayout from '../../Layouts/AuthLayout';
import RegistrationFormFields from '../../Components/RegistrationFormFields';
import { syncFieldErrorFromEvent } from '../../lib/clearFormFieldError';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { buttonClass } from '../../Components/ui';

const emptyAgreements = {
    agree_teacher_agreement: false,
    agree_no_private_solicitation: false,
    agree_info_accurate: false,
};

export default function RegisterTeacher({
    fields = [],
    catalogs = {},
    teacherAgreementPageUrl = '/teacher-agreement',
    teacherAgreementPdfUrl = '/docs/nmf-tutors-teacher-agreement.pdf',
}) {
    const [agreements, setAgreements] = useState(emptyAgreements);
    const agreementsAccepted =
        agreements.agree_teacher_agreement &&
        agreements.agree_no_private_solicitation &&
        agreements.agree_info_accurate;

    return (
        <AuthLayout
            title="Teacher registration"
            heading="Teach with NMF"
            subheading="Where Learning Meets Success! Submit your profile for admin review. Application status starts as Pending until approved."
            wide
        >
            <Form
                action="/register/teacher"
                method="post"
                encType="multipart/form-data"
                className="space-y-4"
                noValidate
                options={{ preserveScroll: true }}
                onError={() => queueMicrotask(focusFirstFieldError)}
            >
                {({ errors, processing, clearErrors, setError }) => (
                    <RegisterTeacherFormBody
                        errors={errors}
                        processing={processing}
                        clearErrors={clearErrors}
                        setError={setError}
                        fields={fields}
                        catalogs={catalogs}
                        teacherAgreementPageUrl={teacherAgreementPageUrl}
                        teacherAgreementPdfUrl={teacherAgreementPdfUrl}
                        agreements={agreements}
                        setAgreements={setAgreements}
                        agreementsAccepted={agreementsAccepted}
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

function RegisterTeacherFormBody({
    errors,
    processing,
    clearErrors,
    setError,
    fields,
    catalogs,
    teacherAgreementPageUrl,
    teacherAgreementPdfUrl,
    agreements,
    setAgreements,
    agreementsAccepted,
}) {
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
                    role="teacher"
                    teacherAgreementPageUrl={teacherAgreementPageUrl}
                    teacherAgreementPdfUrl={teacherAgreementPdfUrl}
                    agreements={agreements}
                    onAgreementsChange={(key, checked) =>
                        setAgreements((current) => ({ ...current, [key]: checked }))
                    }
                />
            </div>

            <button
                className={`${buttonClass} w-full py-3.5 disabled:cursor-not-allowed disabled:opacity-50`}
                disabled={processing || !agreementsAccepted}
            >
                {processing ? 'Submitting…' : 'Submit Teacher Application'}
            </button>
            {!agreementsAccepted ? (
                <p className="text-center text-xs text-slate-500">
                    Accept all three Teacher Agreement checkboxes to enable submit.
                </p>
            ) : null}
        </>
    );
}
