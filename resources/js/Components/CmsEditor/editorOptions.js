export const FONT_FAMILIES = [
    { label: 'Fraunces', value: 'Fraunces, ui-serif, Georgia, serif' },
    { label: 'DM Sans', value: 'DM Sans, ui-sans-serif, system-ui, sans-serif' },
    { label: 'Georgia', value: 'Georgia, ui-serif, serif' },
    { label: 'System', value: 'ui-sans-serif, system-ui, sans-serif' },
];

export const FONT_SIZES = [
    { label: 'Small', value: '0.875rem' },
    { label: 'Body', value: '1rem' },
    { label: 'Lead', value: '1.125rem' },
    { label: 'Large', value: '1.25rem' },
    { label: 'Title', value: '1.5rem' },
    { label: 'H3', value: '1.875rem' },
    { label: 'Section', value: '2rem' },
    { label: 'H2', value: '2.25rem' },
    { label: 'H1', value: '3rem' },
    { label: 'Display', value: '3.5rem' },
    { label: 'Hero', value: '4rem' },
];

export const COLORS = [
    '#ffffff',
    '#cbd5e1',
    '#94a3b8',
    '#64748b',
    '#475569',
    '#0f172a',
    '#0284c7',
    '#00d4fe',
    '#f59e0b',
];

export const TEXT_ALIGNS = [
    { value: 'left', label: 'Left' },
    { value: 'center', label: 'Center' },
    { value: 'right', label: 'Right' },
];

/** Map stored family label to CSS font-family stack. */
export function cssFontFamily(family) {
    const match = FONT_FAMILIES.find((item) => item.label === family || item.value === family);
    return match?.value || family;
}

/** Normalize CSS stack back to stored label for the form. */
export function storedFontFamily(family) {
    const match = FONT_FAMILIES.find((item) => item.label === family || item.value === family);
    return match?.label || 'DM Sans';
}
