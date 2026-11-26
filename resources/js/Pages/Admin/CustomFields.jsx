import { Form, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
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
} from '../../Components/ui';
import { confirmDialog } from '../../lib/confirmDialog';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

const emptyForm = {
    label: '',
    name: '',
    type: 'text',
    optionsText: '',
    placeholder: '',
    help_text: '',
    applies_to: 'both',
    is_required: false,
    is_active: true,
};

function typeNeedsOptions(types, type) {
    return Boolean(types.find((item) => item.value === type)?.requires_options);
}

export default function CustomFields({ fields, types, appliesToOptions }) {
    const [items, setItems] = useState(fields);
    const [dragIndex, setDragIndex] = useState(null);
    const [editing, setEditing] = useState(null);
    const [createForm, setCreateForm] = useState(emptyForm);

    useEffect(() => {
        setItems(fields);
    }, [fields]);

    const editingNeedsOptions = useMemo(
        () => (editing ? typeNeedsOptions(types, editing.type) : false),
        [editing, types],
    );

    const createNeedsOptions = typeNeedsOptions(types, createForm.type);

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
            '/admin/custom-fields/reorder',
            { order: items.map((field) => field.id) },
            { preserveScroll: true, preserveState: true,
            onError: () => queueMicrotask(focusFirstFieldError)
        },
        );
    };

    return (
        <AppLayout title="Dynamic Fields">
            <PageHeader
                title="Dynamic fields"
                description="Create draggable form fields for teacher and student accounts. Supports text, email, phone, textarea, file, checkbox, radio, and dropdown."
            />

            <div className="grid grid-cols-1 items-start gap-6 xl:grid-cols-12 xl:gap-8">
                <div className="min-w-0 xl:col-span-7">
                    <Panel>
                        <PanelHeader
                            title="Field library"
                            description="Drag rows to reorder how fields appear on account forms"
                            count={items.length}
                        />

                        {items.length === 0 ? (
                            <EmptyState
                                title="No custom fields yet"
                                description="Add your first field with the form on the right."
                            />
                        ) : (
                            <ul className="space-y-2">
                                {items.map((field, index) => (
                                    <li
                                        key={field.id}
                                        draggable
                                        onDragStart={() => onDragStart(index)}
                                        onDragOver={(event) => onDragOver(event, index)}
                                        onDragEnd={onDragEnd}
                                        className={`cursor-grab rounded-xl border bg-white p-4 active:cursor-grabbing ${
                                            editing?.id === field.id
                                                ? 'border-sky-400 ring-2 ring-sky-400/20'
                                                : dragIndex === index
                                                  ? 'border-sky-400 ring-2 ring-sky-400/20'
                                                  : 'border-slate-200 hover:border-sky-200'
                                        }`}
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0 space-y-1.5">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="text-xs font-semibold text-slate-400">⋮⋮</span>
                                                    <div className="font-semibold text-slate-900">{field.label}</div>
                                                    <Badge variant="sky">{field.type_label}</Badge>
                                                    {field.is_required && <Badge variant="gold">Required</Badge>}
                                                    {!field.is_active && <Badge variant="slate">Inactive</Badge>}
                                                </div>
                                                <div className="text-xs text-slate-500">
                                                    Key: <span className="font-mono">{field.name}</span>
                                                    <span className="mx-1.5 text-slate-300">·</span>
                                                    Applies to: {field.applies_to}
                                                </div>
                                                {field.options?.length > 0 && (
                                                    <div className="text-xs text-slate-500">
                                                        Options: {field.options.join(', ')}
                                                    </div>
                                                )}
                                            </div>
                                            <RowActions className="shrink-0">
                                                <RowAction
                                                    tone="sky"
                                                    onClick={() => {
                                                        setEditing({
                                                            ...field,
                                                            optionsText: (field.options || []).join('\n'),
                                                        });
                                                        requestAnimationFrame(() => {
                                                            document
                                                                .getElementById('field-form-panel')
                                                                ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                                        });
                                                    }}
                                                >
                                                    Edit
                                                </RowAction>
                                                <RowAction
                                                    tone="danger"
                                                    onClick={async () => {
                                                        const ok = await confirmDialog({
                                                            title: 'Delete this field?',
                                                            message: `“${field.label}” will be removed from custom fields.`,
                                                            confirmLabel: 'Delete field',
                                                            cancelLabel: 'Keep field',
                                                            tone: 'danger',
                                                        });
                                                        if (ok) {
                                                            if (editing?.id === field.id) {
                                                                setEditing(null);
                                                            }
                                                            router.delete(`/admin/custom-fields/${field.id}`);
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
                </div>

                <div className="min-w-0 space-y-6 xl:col-span-5" id="field-form-panel">
                    {editing ? (
                        <Panel className="border-sky-300 ring-2 ring-sky-500/10">
                            <PanelHeader
                                title={`Edit: ${editing.label}`}
                                description="Update this field, then save or cancel to go back"
                                action={
                                    <button
                                        type="button"
                                        className="rounded-lg px-2 py-1 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                                        onClick={() => setEditing(null)}
                                    >
                                        Back to add
                                    </button>
                                }
                            />
                            <Form
                                action={`/admin/custom-fields/${editing.id}`}
                                method="put"
                                className="space-y-4"
                                onSuccess={() => setEditing(null)}
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Label" error={errors.label}>
                                            <input
                                                className={inputClass}
                                                name="label"
                                                value={editing.label}
                                                onChange={(e) => setEditing((f) => ({ ...f, label: e.target.value }))}
                                                required
                                            />
                                        </Field>
                                        <Field label="Field key" error={errors.name}>
                                            <input
                                                className={inputClass}
                                                name="name"
                                                value={editing.name}
                                                onChange={(e) => setEditing((f) => ({ ...f, name: e.target.value }))}
                                            />
                                        </Field>
                                        <Field label="Type" error={errors.type}>
                                            <select
                                                className={inputClass}
                                                name="type"
                                                value={editing.type}
                                                onChange={(e) => setEditing((f) => ({ ...f, type: e.target.value }))}
                                            >
                                                {types.map((type) => (
                                                    <option key={type.value} value={type.value}>
                                                        {type.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        {editingNeedsOptions && (
                                            <Field label="Options (one per line)" error={errors.options}>
                                                <textarea
                                                    className={inputClass}
                                                    rows="4"
                                                    value={editing.optionsText}
                                                    onChange={(e) => setEditing((f) => ({ ...f, optionsText: e.target.value }))}
                                                />
                                                {editing.optionsText
                                                    .split('\n')
                                                    .map((line) => line.trim())
                                                    .filter(Boolean)
                                                    .map((option) => (
                                                        <input key={option} type="hidden" name="options[]" value={option} />
                                                    ))}
                                            </Field>
                                        )}
                                        <Field label="Placeholder" error={errors.placeholder}>
                                            <input className={inputClass} name="placeholder" defaultValue={editing.placeholder || ''} />
                                        </Field>
                                        <Field label="Help text" error={errors.help_text}>
                                            <input className={inputClass} name="help_text" defaultValue={editing.help_text || ''} />
                                        </Field>
                                        <Field label="Applies to" error={errors.applies_to}>
                                            <select className={inputClass} name="applies_to" defaultValue={editing.applies_to}>
                                                {appliesToOptions.map((option) => (
                                                    <option key={option.value} value={option.value}>
                                                        {option.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <label className="flex items-center gap-2 text-sm text-slate-700">
                                            <input
                                                type="checkbox"
                                                name="is_required"
                                                value="1"
                                                defaultChecked={editing.is_required}
                                                className="rounded border-slate-300 text-sky-600"
                                            />
                                            Required
                                        </label>
                                        <label className="flex items-center gap-2 text-sm text-slate-700">
                                            <input type="hidden" name="is_active" value="0" />
                                            <input
                                                type="checkbox"
                                                name="is_active"
                                                value="1"
                                                defaultChecked={editing.is_active}
                                                className="rounded border-slate-300 text-sky-600"
                                            />
                                            Active
                                        </label>
                                        <div className="flex gap-2">
                                            <button className={`${buttonClass} flex-1`} disabled={processing}>
                                                {processing ? 'Saving…' : 'Save changes'}
                                            </button>
                                            <button type="button" className={secondaryButtonClass} onClick={() => setEditing(null)}>
                                                Cancel
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    ) : (
                        <Panel>
                            <PanelHeader title="Add field" description="New fields appear on matching account forms" />
                            <Form
                                action="/admin/custom-fields"
                                method="post"
                                className="space-y-4"
                                resetOnSuccess
                                onSuccess={() => setCreateForm(emptyForm)}
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ errors, processing }) => (
                                    <>
                                        <Field label="Label" error={errors.label}>
                                            <input
                                                className={inputClass}
                                                name="label"
                                                value={createForm.label}
                                                onChange={(e) => setCreateForm((f) => ({ ...f, label: e.target.value }))}
                                                placeholder="Phone number"
                                                required
                                            />
                                        </Field>
                                        <Field label="Field key (optional)" error={errors.name}>
                                            <input
                                                className={inputClass}
                                                name="name"
                                                value={createForm.name}
                                                onChange={(e) => setCreateForm((f) => ({ ...f, name: e.target.value }))}
                                                placeholder="auto from label"
                                            />
                                        </Field>
                                        <Field label="Type" error={errors.type}>
                                            <select
                                                className={inputClass}
                                                name="type"
                                                value={createForm.type}
                                                onChange={(e) => setCreateForm((f) => ({ ...f, type: e.target.value }))}
                                            >
                                                {types.map((type) => (
                                                    <option key={type.value} value={type.value}>
                                                        {type.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        {createNeedsOptions && (
                                            <Field label="Options (one per line)" error={errors.options}>
                                                <textarea
                                                    className={inputClass}
                                                    rows="4"
                                                    value={createForm.optionsText}
                                                    onChange={(e) =>
                                                        setCreateForm((f) => ({ ...f, optionsText: e.target.value }))
                                                    }
                                                    placeholder={'Option A\nOption B'}
                                                />
                                                {createForm.optionsText
                                                    .split('\n')
                                                    .map((line) => line.trim())
                                                    .filter(Boolean)
                                                    .map((option) => (
                                                        <input key={option} type="hidden" name="options[]" value={option} />
                                                    ))}
                                            </Field>
                                        )}
                                        <Field label="Placeholder" error={errors.placeholder}>
                                            <input className={inputClass} name="placeholder" placeholder="Optional hint" />
                                        </Field>
                                        <Field label="Help text" error={errors.help_text}>
                                            <input className={inputClass} name="help_text" placeholder="Shown under the field" />
                                        </Field>
                                        <Field label="Applies to" error={errors.applies_to}>
                                            <select className={inputClass} name="applies_to" defaultValue="both">
                                                {appliesToOptions.map((option) => (
                                                    <option key={option.value} value={option.value}>
                                                        {option.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                        <label className="flex items-center gap-2 text-sm text-slate-700">
                                            <input type="checkbox" name="is_required" value="1" className="rounded border-slate-300 text-sky-600" />
                                            Required
                                        </label>
                                        <label className="flex items-center gap-2 text-sm text-slate-700">
                                            <input type="hidden" name="is_active" value="0" />
                                            <input type="checkbox" name="is_active" value="1" defaultChecked className="rounded border-slate-300 text-sky-600" />
                                            Active
                                        </label>
                                        <button className={`${buttonClass} w-full`} disabled={processing}>
                                            {processing ? 'Creating…' : 'Create field'}
                                        </button>
                                    </>
                                )}
                            </Form>
                        </Panel>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
