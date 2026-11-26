/**
 * Scroll to the first field marked with a validation error and focus its control.
 * Call once after a failed submit — not on every live error update while typing.
 *
 * Retries via requestAnimationFrame so it runs after React paints Inertia errors,
 * then defers scroll/focus so Inertia preserveScroll restoration cannot overwrite it.
 */
export function focusFirstFieldError(attempt = 0) {
    const field = document.querySelector('[data-field-error="true"]');

    if (!field) {
        if (attempt < 20) {
            requestAnimationFrame(() => focusFirstFieldError(attempt + 1));
        }

        return;
    }

    // Inertia restores preserved scroll after onError; wait until that settles.
    window.setTimeout(() => {
        const latest = document.querySelector('[data-field-error="true"]');

        if (!latest) {
            return;
        }

        latest.scrollIntoView({ behavior: 'smooth', block: 'center' });

        const control = [...latest.querySelectorAll('input, select, textarea, button, [tabindex]:not([tabindex="-1"])')].find(
            (element) => {
                if (element.disabled || element.getAttribute('aria-disabled') === 'true') {
                    return false;
                }

                if (element instanceof HTMLInputElement && element.type === 'hidden') {
                    return false;
                }

                const style = window.getComputedStyle(element);

                if (style.display === 'none' || style.visibility === 'hidden') {
                    return false;
                }

                return typeof element.focus === 'function';
            },
        );

        if (control) {
            control.focus({ preventScroll: true });
        }
    }, 50);
}
