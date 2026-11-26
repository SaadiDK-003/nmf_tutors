export default function TeacherAgreementsFields({
    agreementPageUrl,
    agreementPdfUrl,
    values = {
        agree_teacher_agreement: false,
        agree_no_private_solicitation: false,
        agree_info_accurate: false,
    },
    onChange,
    errors = {},
}) {
    const items = [
        {
            name: 'agree_teacher_agreement',
            label: (
                <>
                    I accept the{' '}
                    <a
                        href={agreementPageUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="font-semibold text-sky-700 underline decoration-sky-300 underline-offset-2 hover:text-sky-900"
                    >
                        NMF Tutors Teacher Agreement
                    </a>
                    .
                </>
            ),
        },
        {
            name: 'agree_no_private_solicitation',
            label: 'I agree not to privately solicit, contact, or teach NMF-assigned students outside the Academy portal without prior written permission.',
        },
        {
            name: 'agree_info_accurate',
            label: 'I confirm that all information submitted in this application is accurate.',
        },
    ];

    return (
        <div className="sm:col-span-2 space-y-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="text-sm font-semibold text-slate-900">Teacher Agreement</h3>
                <a
                    href={agreementPdfUrl}
                    download
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-sm font-semibold text-sky-700 hover:text-sky-900"
                >
                    Download Teacher Agreement (PDF)
                </a>
            </div>

            <div className="space-y-3">
                {items.map((item) => (
                    <label key={item.name} className="flex items-start gap-3 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            name={item.name}
                            value="1"
                            checked={Boolean(values[item.name])}
                            onChange={(event) => onChange(item.name, event.target.checked)}
                            className="mt-1 h-4 w-4 shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                            required
                        />
                        <span className="min-w-0 flex-1 leading-relaxed">
                            {item.label}
                            {errors[item.name] ? (
                                <span className="mt-1 block text-xs font-medium text-rose-600">{errors[item.name]}</span>
                            ) : null}
                        </span>
                    </label>
                ))}
            </div>
        </div>
    );
}
