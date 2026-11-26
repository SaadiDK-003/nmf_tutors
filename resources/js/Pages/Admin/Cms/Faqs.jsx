import { Form, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../../Layouts/AppLayout';
import {
    Badge,
    EmptyState,
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    RowActions,
    buttonClass,
    inputClass,
    secondaryButtonClass,
} from '../../../Components/ui';
import { confirmDialog } from '../../../lib/confirmDialog';
import { focusFirstFieldError } from '../../../lib/focusFirstFieldError';

const blank = { question: '', answer: '', is_published: true, sort_order: 0 };

export default function Faqs({ faqs = [] }) {
    const [editing, setEditing] = useState(null);

    return (
        <AppLayout title="FAQs">
            <PageHeader title="FAQs" description="Manage frequently asked questions shown on the public site." />

            <div className="grid gap-6 xl:grid-cols-2">
                <Panel>
                    <PanelHeader title="All FAQs" count={faqs.length} />
                    {faqs.length === 0 ? (
                        <EmptyState title="No FAQs" />
                    ) : (
                        <ul className="space-y-3">
                            {faqs.map((faq) => (
                                <li key={faq.id} className="rounded-xl border border-slate-200 p-4">
                                    <div className="flex justify-between gap-3">
                                        <div>
                                            <div className="font-semibold text-slate-900">{faq.question}</div>
                                            <p className="mt-1 line-clamp-2 text-sm text-slate-500">{faq.answer}</p>
                                            <div className="mt-2">
                                                <Badge variant={faq.is_published ? 'emerald' : 'slate'}>
                                                    {faq.is_published ? 'Published' : 'Hidden'}
                                                </Badge>
                                            </div>
                                        </div>
                                        <RowActions className="flex-col items-stretch sm:items-end">
                                            <RowAction tone="sky" onClick={() => setEditing(faq)}>
                                                Edit
                                            </RowAction>
                                            <RowAction
                                                tone="danger"
                                                onClick={async () => {
                                                    const ok = await confirmDialog({
                                                        title: 'Delete this FAQ?',
                                                        message: 'It will no longer appear on the public website.',
                                                        confirmLabel: 'Delete FAQ',
                                                        cancelLabel: 'Keep FAQ',
                                                        tone: 'danger',
                                                    });
                                                    if (ok) {
                                                        router.delete(`/admin/cms/faqs/${faq.id}`);
                                                    }
                                                }}
                                            >
                                                Delete
                                            </RowAction>
                                        </RowActions>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel>
                    <PanelHeader title={editing ? 'Edit FAQ' : 'Add FAQ'} />
                    <Form
                        action={editing ? `/admin/cms/faqs/${editing.id}` : '/admin/cms/faqs'}
                        key={editing?.id ?? 'create'}
                        method={editing ? 'put' : 'post'}
                        className="space-y-4"
                        onSuccess={() => setEditing(null)}
                        options={{ preserveScroll: true }}
                        onError={() => queueMicrotask(focusFirstFieldError)}>
                        {({ errors, processing }) => {
                            const values = editing ?? blank;
                            return (
                                <>
                                    <Field label="Question" error={errors.question}>
                                        <input className={inputClass} name="question" defaultValue={values.question} key={`q-${values.id || 'new'}`} required />
                                    </Field>
                                    <Field label="Answer" error={errors.answer}>
                                        <textarea className={inputClass} name="answer" rows={5} defaultValue={values.answer} key={`a-${values.id || 'new'}`} required />
                                    </Field>
                                    <Field label="Sort order" error={errors.sort_order}>
                                        <input className={inputClass} type="number" name="sort_order" defaultValue={values.sort_order ?? 0} key={`s-${values.id || 'new'}`} />
                                    </Field>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="is_published" value="1" defaultChecked={values.is_published} key={`p-${values.id || 'new'}`} />
                                        Published
                                    </label>
                                    <div className="flex gap-2">
                                        <button className={buttonClass} disabled={processing}>
                                            {processing ? 'Saving…' : editing ? 'Save changes' : 'Create FAQ'}
                                        </button>
                                        {editing && (
                                            <button type="button" className={secondaryButtonClass} onClick={() => setEditing(null)}>
                                                Cancel
                                            </button>
                                        )}
                                    </div>
                                </>
                            );
                        }}
                    </Form>
                </Panel>
            </div>
        </AppLayout>
    );
}
