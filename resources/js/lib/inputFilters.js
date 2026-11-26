/**
 * Keep phone-friendly characters only (digits and common separators). Blocks letters.
 */
export function sanitizePhoneInput(value) {
    return String(value ?? '').replace(/[^\d+()\s.-]/g, '');
}

/**
 * Digits only (for age and similar integer fields).
 */
export function sanitizeDigitsInput(value) {
    return String(value ?? '').replace(/\D+/g, '');
}

export function isPhoneFieldName(name) {
    return ['phone', 'parent_whatsapp', 'student_whatsapp', 'alternate_contact'].includes(name);
}
