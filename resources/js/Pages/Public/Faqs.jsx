import { useState } from 'react';
import PublicLayout from '../../Layouts/PublicLayout';

export default function Faqs({ faqs = [] }) {
    const [openId, setOpenId] = useState(faqs[0]?.id ?? null);

    return (
        <PublicLayout title="FAQs" description="Answers to common questions about NMF Tutors.">
            <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                <h1 className="font-display text-4xl font-semibold tracking-tight text-slate-900">FAQs</h1>
                <p className="mt-3 text-slate-500">Quick answers about accounts, classes, and getting started.</p>
                <div className="mt-10 space-y-3">
                    {faqs.map((faq) => {
                        const open = openId === faq.id;
                        return (
                            <div key={faq.id} className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                                <button
                                    type="button"
                                    className="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                                    onClick={() => setOpenId(open ? null : faq.id)}
                                >
                                    <span className="font-medium text-slate-900">{faq.question}</span>
                                    <span className="text-slate-400">{open ? '−' : '+'}</span>
                                </button>
                                {open && <div className="border-t border-slate-100 px-5 py-4 text-sm leading-relaxed text-slate-600">{faq.answer}</div>}
                            </div>
                        );
                    })}
                </div>
            </div>
        </PublicLayout>
    );
}
