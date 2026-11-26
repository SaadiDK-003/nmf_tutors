import { Form, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import {
    Badge,
    EmptyState,
    Field,
    PageHeader,
    Panel,
    PanelHeader,
    RowAction,
    buttonClass,
    inputClass,
    secondaryButtonClass,
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

export default function RegistrationForms({ role = 'teacher', fields = [], availableCustomFields = [] }) {
    const [items, setItems] = useState(fields);
    const [dragIndex, setDragIndex] = useState(null);

    useEffect(() => {
        setItems(fields);
    }, [fields]);

    const onDragStart = (index) => setDragIndex(index);

    const onDragOver = (event, index) => {
        event.preventDefault();
        if (dragIndex === null || dragIndex === index) {
            return;
        }

        setItems((current) => {
            const next = [...current];
            const [moved] = next.splice(dragIndex, 1);
            next.splice(index, 0, moved);

            return next;
        });
        setDragIndex(index);
    };

    const onDragEnd = () => {
        setDragIndex(null);
        router.post(
            '/admin/registration-forms/reorder',
            { role, order: items.map((field) => field.id) },
            { preserveScroll: true, preserveState: true,
            onError: () => queueMicrotask(focusFirstFieldError)
        },
        );
    };

    return (
        <AppLayout title="Registration forms">
            <PageHeader
                title="Registration forms"
                description="Super Admin form builder for public teacher and student registration. Drag to reorder; attach Dynamic Fields for extras."
            />

            <div className="mb-6 flex flex-wrap gap-2">
                {['teacher', 'student'].map((value) => (
                    <Link
                        key={value}
                        href={`/admin/registration-forms?role=${value}`}
                        className={`${role === value ? buttonClass : secondaryButtonClass} !py-2 text-xs`}
                    >
                        {value === 'teacher' ? 'Teacher form' : 'Student form'}
                    </Link>
                ))}
                <Link href="/admin/custom-fields" className={`${secondaryButtonClass} !py-2 text-xs`}>
                    Manage Dynamic Fields
                </Link>
            </div>

            <div className="grid gap-6 xl:grid-cols-12">
                <div className="xl:col-span-8">
                    <Panel>
                        <PanelHeader
                            title={`${role === 'teacher' ? 'Teacher' : 'Student'} registration fields`}
                            count={items.length}
                        />
                        {items.length === 0 ? (
                            <EmptyState title="No fields" description="Defaults will seed on first visit." />
                        ) : (
                            <ul className="space-y-3">
                                {items.map((field, index) => (
                                    <li
                                        key={field.id}
                                        draggable
                                        onDragStart={() => onDragStart(index)}
                                        onDragOver={(event) => onDragOver(event, index)}
                                        onDragEnd={onDragEnd}
                                        className={`rounded-xl border bg-white p-4 ${
                                            dragIndex === index ? 'border-sky-400 ring-2 ring-sky-200' : 'border-slate-200'
                                        }`}
                                    >
                                        <div className="mb-3 flex flex-wrap items-center gap-2">
                                            <span className="cursor-grab text-slate-400" title="Drag to reorder">
                                                ⋮⋮
                                            </span>
                                            <span className="font-semibold text-slate-900">{field.label}</span>
                                            <Badge variant={field.source === 'system' ? 'slate' : 'sky'}>
                                                {field.source}
                                            </Badge>
                                            <Badge variant="cyan">{field.type}</Badge>
                                            {field.is_locked && <Badge variant="gold">Locked</Badge>}
                                        </div>

                                        <Form
                                            action={`/admin/registration-forms/${field.id}`}
                                            method="put"
                                            className="grid gap-3 @md:grid-cols-2"
                                            options={{ preserveScroll: true }}
                                            onError={() => queueMicrotask(focusFirstFieldError)}>
                                            {({ errors, processing }) => (
                                                <>
                                                    <Field label="Label" error={errors.label_override}>
                                                        <input
                                                            className={inputClass}
                                                            name="label_override"
                                                            defaultValue={field.label}
                                                        />
                                                    </Field>
                                                    <div className="flex flex-wrap items-end gap-4 text-sm">
                                                        <label className="flex items-center gap-2">
                                                            <input
                                                                type="checkbox"
                                                                name="is_visible"
                                                                value="1"
                                                                defaultChecked={field.is_visible}
                                                                disabled={field.is_locked}
                                                            />
                                                            Visible
                                                        </label>
                                                        <label className="flex items-center gap-2">
                                                            <input
                                                                type="checkbox"
                                                                name="is_required"
                                                                value="1"
                                                                defaultChecked={field.is_required}
                                                                disabled={field.is_locked}
                                                            />
                                                            Required
                                                        </label>
                                                        <button className={`${buttonClass} !py-2 text-xs`} disabled={processing}>
                                                            Save
                                                        </button>
                                                        {field.source === 'custom' && (
                                                            <RowAction
                                                                tone="danger"
                                                                onClick={async () => {
                                                                    const ok = await confirmDialog({
                                                                        title: 'Remove this field?',
                                                                        message: 'It will no longer appear on the registration form.',
                                                                        confirmLabel: 'Remove field',
                                                                        cancelLabel: 'Keep field',
                                                                        tone: 'danger',
                                                                    });
                                                                    if (ok) {
                                                                        router.delete(`/admin/registration-forms/${field.id}`);
                                                                    }
                                                                }}
                                                            >
                                                                Remove
                                                            </RowAction>
                                                        )}
                                                    </div>
                                                </>
                                            )}
                                        </Form>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <div className="xl:col-span-4">
                    <Panel>
                        <PanelHeader title="Add Dynamic Field" description="Attach an existing catalog field" />
                        {availableCustomFields.length === 0 ? (
                            <p className="text-sm text-slate-500">
                                No unused Dynamic Fields for this role. Create one under Fields, then attach it here.
                            </p>
                        ) : (
                            <Form action="/admin/registration-forms/attach" method="post" className="space-y-3" resetOnSuccess
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <input type="hidden" name="role" value={role} />
                                        <Field label="Field" error={errors.custom_field_id}>
                                            <select className={inputClass} name="custom_field_id" required defaultValue="">
                                                <option value="" disabled>
                                                    Choose field
                                                </option>
                                                {availableCustomFields.map((field) => (
                                                    <option key={field.id} value={field.id}>
                                                        {field.label} ({field.type})
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="is_required" value="1" />
                                            Required on this form
                                        </label>
                                        <button className={`${buttonClass} w-full`} disabled={processing}>
                                            {processing ? 'Adding…' : 'Add to form'}
                                        </button>
                                    </>
                                )}
                            </Form>
                        )}
                    </Panel>
                </div>
            </div>
        </AppLayout>
    );
}
