import { slugifyTitle } from './slugify';

function slugInputFromEvent(event) {
    const form = event.currentTarget?.form;
    if (!form) {
        return null;
    }

    const field = form.elements.namedItem('slug');

    return field instanceof HTMLInputElement ? field : null;
}

/**
 * Fill slug from title on blur unless the user manually edited the slug.
 */
export function onTitleBlurAutoSlug(event) {
    const slugInput = slugInputFromEvent(event);
    if (!slugInput) {
        return;
    }

    if (slugInput.dataset.manual === '1' && slugInput.value.trim() !== '') {
        return;
    }

    const next = slugifyTitle(event.currentTarget.value);
    slugInput.value = next;
    slugInput.dataset.manual = '0';
}

/**
 * Mark slug as manually edited so title blur stops overwriting it.
 * Clearing the field re-enables autofill.
 */
export function onSlugInputManualLock(event) {
    const slugInput = event.currentTarget;
    if (!(slugInput instanceof HTMLInputElement)) {
        return;
    }

    slugInput.dataset.manual = slugInput.value.trim() === '' ? '0' : '1';
}

/**
 * Existing saved slugs start locked so editing the title does not rewrite URLs.
 */
export function initialSlugManualLock(existingSlug) {
    return filledSlug(existingSlug) ? '1' : '0';
}

function filledSlug(value) {
    return String(value ?? '').trim() !== '';
}
