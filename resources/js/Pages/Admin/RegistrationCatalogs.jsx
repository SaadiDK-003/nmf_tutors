import { Form, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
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

export default function RegistrationCatalogs({ groups = [], taxonomy = [], all_subjects = [] }) {
    const [activeGroupKey, setActiveGroupKey] = useState(groups[0]?.key ?? 'subjects');
    const [selectedProgrammeId, setSelectedProgrammeId] = useState(taxonomy[0]?.id ?? null);
    const [editingOption, setEditingOption] = useState(null);

    const activeGroup = useMemo(
        () => groups.find((group) => group.key === activeGroupKey) ?? groups[0],
        [groups, activeGroupKey],
    );

    const selectedProgramme = useMemo(
        () => taxonomy.find((item) => item.id === selectedProgrammeId) ?? taxonomy[0],
        [taxonomy, selectedProgrammeId],
    );

    const selectGroup = (key) => {
        setActiveGroupKey(key);
        setEditingOption(null);
    };

    const startEditOption = (option) => {
        setEditingOption(option);
        requestAnimationFrame(() => {
            document.getElementById('option-form-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    };

    return (
        <AppLayout title="Registration options">
            <PageHeader
                title="Registration options"
                description="Manage subject lists, qualifications, experience bands, and the student curriculum cascade (programme → class/level → subjects)."
            />

            <div className="mb-6 flex flex-wrap gap-2">
                {groups.map((group) => (
                    <button
                        key={group.key}
                        type="button"
                        onClick={() => selectGroup(group.key)}
                        className={`rounded-xl px-4 py-2 text-sm font-semibold transition ${
                            activeGroup?.key === group.key
                                ? 'bg-sky-600 text-white'
                                : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                        }`}
                    >
                        {group.label}
                    </button>
                ))}
                <button
                    type="button"
                    onClick={() => selectGroup('taxonomy')}
                    className={`rounded-xl px-4 py-2 text-sm font-semibold transition ${
                        activeGroupKey === 'taxonomy'
                            ? 'bg-sky-600 text-white'
                            : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                    }`}
                >
                    Curriculum cascade
                </button>
            </div>

            {activeGroupKey !== 'taxonomy' && activeGroup ? (
                <div className="grid items-start gap-6 xl:grid-cols-12">
                    <Panel className="xl:col-span-7">
                        <PanelHeader title={activeGroup.label} count={activeGroup.options?.length ?? 0} />
                        {(activeGroup.options ?? []).length === 0 ? (
                            <EmptyState title="No options yet" description="Add the first option with the form on the right." />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {activeGroup.options.map((option) => (
                                    <li key={option.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                        <div>
                                            <div className="font-medium text-slate-900">{option.label}</div>
                                            <div className="text-xs text-slate-500">{option.value}</div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={option.is_active ? 'emerald' : 'slate'}>
                                                {option.is_active ? 'Active' : 'Hidden'}
                                            </Badge>
                                            <RowActions>
                                                <RowAction
                                                    tone="sky"
                                                    active={editingOption?.id === option.id}
                                                    onClick={() => startEditOption(option)}
                                                >
                                                    {editingOption?.id === option.id ? 'Editing' : 'Edit'}
                                                </RowAction>
                                                <RowAction
                                                    tone="neutral"
                                                    onClick={() =>
                                                        router.put(`/admin/registration-catalogs/options/${option.id}`, {
                                                            label: option.label,
                                                            is_active: !option.is_active,
                                                            sort_order: option.sort_order,
                                                        })
                                                    }
                                                >
                                                    {option.is_active ? 'Hide' : 'Show'}
                                                </RowAction>
                                                <RowAction
                                                    tone="danger"
                                                    onClick={async () => {
                                                        const ok = await confirmDialog({
                                                            title: 'Remove this option?',
                                                            message: `“${option.label}” will be removed from the registration catalog.`,
                                                            confirmLabel: 'Remove option',
                                                            cancelLabel: 'Keep option',
                                                            tone: 'danger',
                                                        });
                                                        if (ok) {
                                                            if (editingOption?.id === option.id) {
                                                                setEditingOption(null);
                                                            }
                                                            router.delete(`/admin/registration-catalogs/options/${option.id}`);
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

                    <div id="option-form-panel" className="xl:col-span-5 xl:sticky xl:top-24 self-start">
                        <Panel className={editingOption ? 'border-sky-300 ring-2 ring-sky-500/10' : ''}>
                            <PanelHeader
                                title={
                                    editingOption
                                        ? `Edit ${activeGroup.label.toLowerCase()}`
                                        : `Add ${activeGroup.label.toLowerCase()}`
                                }
                            />
                            {editingOption ? (
                                <Form
                                    key={`edit-${editingOption.id}`}
                                    action={`/admin/registration-catalogs/options/${editingOption.id}`}
                                    method="put"
                                    className="space-y-4"
                                    options={{ preserveScroll: true }}
                                    onSuccess={() => setEditingOption(null)}
                                    onError={() => queueMicrotask(focusFirstFieldError)}>
                                    {({ processing }) => (
                                        <>
                                            <Field label="Label">
                                                <input
                                                    className={inputClass}
                                                    name="label"
                                                    defaultValue={editingOption.label}
                                                    required
                                                    placeholder="e.g. Mathematics"
                                                />
                                            </Field>
                                            <p className="text-xs text-slate-500">
                                                Value key stays <span className="font-mono">{editingOption.value}</span> (used by forms).
                                            </p>
                                            <input type="hidden" name="is_active" value="0" />
                                            <label className="flex items-center gap-2 text-sm text-slate-700">
                                                <input
                                                    type="checkbox"
                                                    name="is_active"
                                                    value="1"
                                                    defaultChecked={Boolean(editingOption.is_active)}
                                                />
                                                Active
                                            </label>
                                            <input type="hidden" name="sort_order" value={editingOption.sort_order ?? 0} />
                                            <div className="flex flex-wrap gap-2">
                                                <button type="submit" className={buttonClass} disabled={processing}>
                                                    {processing ? 'Saving…' : 'Save changes'}
                                                </button>
                                                <button
                                                    type="button"
                                                    className={secondaryButtonClass}
                                                    onClick={() => setEditingOption(null)}
                                                >
                                                    Cancel
                                                </button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            ) : (
                                <Form action="/admin/registration-catalogs/options" method="post" className="space-y-4"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                    {({ processing }) => (
                                        <>
                                            <input type="hidden" name="group_key" value={activeGroup.key} />
                                            <Field label="Label">
                                                <input
                                                    className={inputClass}
                                                    name="label"
                                                    required
                                                    placeholder="e.g. Mathematics"
                                                />
                                            </Field>
                                            <label className="flex items-center gap-2 text-sm text-slate-700">
                                                <input type="checkbox" name="is_active" value="1" defaultChecked />
                                                Active
                                            </label>
                                            <button type="submit" className={buttonClass} disabled={processing}>
                                                {processing ? 'Saving…' : 'Add option'}
                                            </button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </Panel>
                    </div>
                </div>
            ) : (
                <div className="grid gap-6 xl:grid-cols-12">
                    <Panel className="xl:col-span-4">
                        <PanelHeader title="Programmes" count={taxonomy.length} />
                        <ul className="mb-4 space-y-2">
                            {taxonomy.map((programme) => (
                                <li key={programme.id}>
                                    <button
                                        type="button"
                                        onClick={() => setSelectedProgrammeId(programme.id)}
                                        className={`flex w-full items-center justify-between rounded-xl border px-3 py-3 text-left text-sm font-semibold ${
                                            selectedProgramme?.id === programme.id
                                                ? 'border-sky-300 bg-sky-50 text-sky-900'
                                                : 'border-slate-200 bg-white text-slate-800 hover:bg-slate-50'
                                        }`}
                                    >
                                        <span>{programme.name}</span>
                                        <Badge variant={programme.is_active ? 'emerald' : 'slate'}>
                                            {programme.levels?.length ?? 0} levels
                                        </Badge>
                                    </button>
                                </li>
                            ))}
                        </ul>
                        <Form action="/admin/registration-catalogs/programmes" method="post" className="space-y-3 border-t border-slate-100 pt-4"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                            {({ processing }) => (
                                <>
                                    <Field label="New programme">
                                        <input className={inputClass} name="name" required placeholder="e.g. IGCSE" />
                                    </Field>
                                    <button type="submit" className={buttonClass} disabled={processing}>
                                        Add programme
                                    </button>
                                </>
                            )}
                        </Form>
                    </Panel>

                    <Panel className="xl:col-span-8">
                        <PanelHeader
                            title={selectedProgramme ? `${selectedProgramme.name} · classes / levels` : 'Classes / levels'}
                        />
                        {!selectedProgramme ? (
                            <EmptyState title="Select a programme" description="Choose a curriculum on the left." />
                        ) : (
                            <>
                                <ul className="mb-6 space-y-4">
                                    {(selectedProgramme.levels ?? []).map((level) => (
                                        <li key={level.id} className="rounded-2xl border border-slate-200 p-4">
                                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                                <div className="font-semibold text-slate-900">{level.name}</div>
                                                <RowAction
                                                    tone="danger"
                                                    onClick={async () => {
                                                        const ok = await confirmDialog({
                                                            title: 'Delete this level?',
                                                            message: `“${level.name}” will be removed from the programme.`,
                                                            confirmLabel: 'Delete level',
                                                            cancelLabel: 'Keep level',
                                                            tone: 'danger',
                                                        });
                                                        if (ok) {
                                                            router.delete(`/admin/registration-catalogs/levels/${level.id}`);
                                                        }
                                                    }}
                                                >
                                                    Delete
                                                </RowAction>
                                            </div>
                                            <Form
                                                action={`/admin/registration-catalogs/levels/${level.id}`}
                                                method="put"
                                                className="space-y-3"
                                                options={{ preserveScroll: true }}
                                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                                {({ processing }) => (
                                                    <>
                                                        <Field label="Level name">
                                                            <input
                                                                className={inputClass}
                                                                name="name"
                                                                defaultValue={level.name}
                                                                required
                                                            />
                                                        </Field>
                                                        <Field label="Subjects for this level">
                                                            <div className="max-h-48 space-y-2 overflow-y-auto rounded-xl border border-slate-200 p-3">
                                                                {all_subjects.map((subject) => (
                                                                    <label
                                                                        key={subject.id}
                                                                        className="flex min-h-10 items-center gap-3 text-sm text-slate-700"
                                                                    >
                                                                        <input
                                                                            type="checkbox"
                                                                            name="subject_ids[]"
                                                                            value={subject.id}
                                                                            defaultChecked={(level.subject_ids ?? []).includes(
                                                                                subject.id,
                                                                            )}
                                                                            className="h-4 w-4"
                                                                        />
                                                                        {subject.label}
                                                                    </label>
                                                                ))}
                                                            </div>
                                                        </Field>
                                                        <button type="submit" className={secondaryButtonClass} disabled={processing}>
                                                            Save level
                                                        </button>
                                                    </>
                                                )}
                                            </Form>
                                        </li>
                                    ))}
                                </ul>

                                <Form
                                    action="/admin/registration-catalogs/levels"
                                    method="post"
                                    className="space-y-3 rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-4"
                                    options={{ preserveScroll: true }}
                                    onError={() => queueMicrotask(focusFirstFieldError)}>
                                    {({ processing }) => (
                                        <>
                                            <input type="hidden" name="programme_id" value={selectedProgramme.id} />
                                            <Field label="Add class / level">
                                                <input className={inputClass} name="name" required placeholder="e.g. Grade 10" />
                                            </Field>
                                            <Field label="Attach subjects">
                                                <div className="max-h-40 space-y-2 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3">
                                                    {all_subjects.map((subject) => (
                                                        <label
                                                            key={subject.id}
                                                            className="flex min-h-10 items-center gap-3 text-sm text-slate-700"
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                name="subject_ids[]"
                                                                value={subject.id}
                                                                className="h-4 w-4"
                                                            />
                                                            {subject.label}
                                                        </label>
                                                    ))}
                                                </div>
                                            </Field>
                                            <button type="submit" className={buttonClass} disabled={processing}>
                                                Add level
                                            </button>
                                        </>
                                    )}
                                </Form>
                            </>
                        )}
                    </Panel>
                </div>
            )}
        </AppLayout>
    );
}
