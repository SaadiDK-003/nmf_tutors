import { useEffect, useMemo, useState } from 'react';
import { inputClass } from './ui';

function normalizeTitle(title) {
    return String(title || '')
        .trim()
        .toLowerCase();
}

/**
 * Searchable checkbox student picker with selected chips.
 * Emits hidden inputs named student_ids[] for Inertia Form posts.
 */
export default function StudentMultiSelect({
    students = [],
    defaultSelectedIds = [],
    name = 'student_ids[]',
    error = null,
    blockedTitle = '',
    studentSubjectTitles = {},
    allowStudentIds = [],
}) {
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState(() => new Set(defaultSelectedIds.map(String)));
    const allowed = useMemo(() => new Set(allowStudentIds.map(String)), [allowStudentIds]);
    const normalizedBlocked = normalizeTitle(blockedTitle);

    const isBlocked = (student) => {
        if (!normalizedBlocked) {
            return false;
        }

        if (allowed.has(String(student.id))) {
            return false;
        }

        const titles = studentSubjectTitles[String(student.id)] || studentSubjectTitles[student.id] || [];

        return titles.some((title) => normalizeTitle(title) === normalizedBlocked);
    };

    useEffect(() => {
        setSelected((prev) => {
            const next = new Set(prev);
            let changed = false;

            students.forEach((student) => {
                const key = String(student.id);
                if (next.has(key) && isBlocked(student)) {
                    next.delete(key);
                    changed = true;
                }
            });

            return changed ? next : prev;
        });
        // Re-evaluate when the subject title or enrollment map changes.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [normalizedBlocked, studentSubjectTitles, students, allowed]);

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        if (!needle) {
            return students;
        }

        return students.filter((student) => {
            const haystack = `${student.name} ${student.email || ''}`.toLowerCase();

            return haystack.includes(needle);
        });
    }, [students, query]);

    const selectedStudents = useMemo(
        () => students.filter((student) => selected.has(String(student.id))),
        [students, selected],
    );

    const toggle = (id, blocked = false) => {
        if (blocked) {
            return;
        }

        const key = String(id);
        setSelected((prev) => {
            const next = new Set(prev);
            if (next.has(key)) {
                next.delete(key);
            } else {
                next.add(key);
            }

            return next;
        });
    };

    const clearAll = () => setSelected(new Set());

    return (
        <div className="space-y-3">
            {Array.from(selected).map((id) => (
                <input key={id} type="hidden" name={name} value={id} />
            ))}

            {selectedStudents.length > 0 && (
                <div className="flex flex-wrap items-center gap-2">
                    {selectedStudents.map((student) => (
                        <button
                            key={student.id}
                            type="button"
                            onClick={() => toggle(student.id)}
                            className="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-900 hover:bg-sky-100"
                            title="Click to remove"
                        >
                            <span>{student.name}</span>
                            <span className="text-sky-500" aria-hidden>
                                ×
                            </span>
                        </button>
                    ))}
                    <button type="button" onClick={clearAll} className="text-xs font-semibold text-slate-500 hover:text-slate-800">
                        Clear all
                    </button>
                </div>
            )}

            <input
                type="search"
                className={inputClass}
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Search students by name or email…"
            />

            <div className="max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white">
                {filtered.length === 0 ? (
                    <p className="px-3 py-6 text-center text-xs text-slate-500">No students match your search.</p>
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {filtered.map((student) => {
                            const checked = selected.has(String(student.id));
                            const blocked = isBlocked(student);

                            return (
                                <li key={student.id}>
                                    <label
                                        className={`flex items-start gap-3 px-3 py-2.5 ${
                                            blocked ? 'cursor-not-allowed bg-slate-50/80 opacity-75' : 'cursor-pointer hover:bg-slate-50'
                                        }`}
                                    >
                                        <input
                                            type="checkbox"
                                            className="mt-1"
                                            checked={checked}
                                            disabled={blocked}
                                            onChange={() => toggle(student.id, blocked)}
                                        />
                                        <span className="min-w-0">
                                            <span className="block text-sm font-medium text-slate-900">{student.name}</span>
                                            {student.email && (
                                                <span className="block truncate text-xs text-slate-500">{student.email}</span>
                                            )}
                                            {blocked && blockedTitle ? (
                                                <span className="mt-0.5 block text-[11px] font-medium text-amber-700">
                                                    Already in {blockedTitle.trim()}
                                                </span>
                                            ) : null}
                                        </span>
                                    </label>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>

            <p className="text-[11px] text-slate-500">
                {selected.size} selected
                {blockedTitle
                    ? ' — students already on this subject title are locked (other subjects stay available).'
                    : ''}
                {error ? ` — ${error}` : ''}
            </p>
        </div>
    );
}
