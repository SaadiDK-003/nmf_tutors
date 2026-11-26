/**
 * Resolve Laravel/Inertia error keys related to an input name
 * (subjects[] → subjects, subjects.0, etc.).
 */
export function fieldBaseName(name) {
    if (!name) {
        return '';
    }

    return String(name)
        .replace(/\[\d*\]$/g, '')
        .replace(/\[\]$/g, '')
        .replace(/\[([^\]]+)\]/g, '.$1');
}

function relatedErrorKeys(errors, name) {
    if (!name || !errors) {
        return [];
    }

    const base = fieldBaseName(name);

    return Object.keys(errors).filter(
        (key) => key === name || key === base || key.startsWith(`${base}.`) || key.startsWith(`${base}[`),
    );
}

export function attributeLabel(name, explicit) {
    if (explicit) {
        return explicit;
    }

    return fieldBaseName(name).replaceAll('_', ' ');
}

export function requiredMessage(name, label) {
    return `The ${attributeLabel(name, label)} field is required.`;
}

export function isEmptyValue(value) {
    if (value == null) {
        return true;
    }

    if (Array.isArray(value)) {
        return value.length === 0;
    }

    if (typeof value === 'boolean') {
        return value === false;
    }

    return String(value).trim() === '';
}

/**
 * Clear Inertia Form validation errors for one or more field keys.
 */
export function clearErrorsFor(clearErrors, errors = {}, ...names) {
    if (typeof clearErrors !== 'function') {
        return;
    }

    const bases = names.filter(Boolean).map((name) => fieldBaseName(name));
    const keys = [...new Set([...bases, ...bases.flatMap((name) => relatedErrorKeys(errors, name))])];

    if (keys.length > 0) {
        clearErrors(...keys);
    }
}

/**
 * First Inertia/Laravel error for a field name, including nested keys
 * (e.g. availability.1.end when looking up availability).
 */
export function firstRelatedError(errors = {}, name) {
    if (!name || !errors) {
        return null;
    }

    const keys = relatedErrorKeys(errors, name);

    if (keys.length === 0) {
        return null;
    }

    const message = errors[keys[0]];

    return Array.isArray(message) ? message[0] : message;
}

/**
 * Live required validation (jQuery Validate-style after first failed submit):
 * empty required → show error; filled → clear error.
 */
export function validateRequiredField({ clearErrors, setError, errors, live }, name, value, { required = true, label } = {}) {
    if (!name) {
        return;
    }

    if (!live) {
        clearErrorsFor(clearErrors, errors, name);
        return;
    }

    if (required && isEmptyValue(value)) {
        clearErrorsFor(clearErrors, errors, name);
        setError?.(fieldBaseName(name), requiredMessage(name, label));
        return;
    }

    clearErrorsFor(clearErrors, errors, name);
}

/**
 * Sync required error from a native input/change event.
 */
export function syncFieldErrorFromEvent({ clearErrors, setError, errors, live }, event) {
    const target = event?.target;
    if (!target || target.dataset?.liveValidate === 'false') {
        return;
    }

    // Prefer real submit name; data-error-field alone is for composed widgets handled in React.
    const named = target.getAttribute?.('name') || (target.name && String(target.name)) || '';
    if (!named) {
        return;
    }

    const required =
        Boolean(target.required) ||
        target.dataset?.required === 'true' ||
        target.getAttribute?.('aria-required') === 'true';

    let value;
    if (target.type === 'checkbox' || target.type === 'radio') {
        value = target.checked;
    } else if (target.type === 'file') {
        value = target.files?.length ? '1' : '';
    } else {
        value = target.value;
    }

    validateRequiredField(
        { clearErrors, setError, errors, live },
        named,
        value,
        {
            required,
            label: target.dataset?.errorLabel,
        },
    );
}
