/**
 * Keep brand media on the current host.
 * Absolute URLs from an old APP_URL (e.g. previous staging domain) otherwise 404.
 */
export function sameOriginAsset(url, fallback = '') {
    if (!url || typeof url !== 'string') {
        return fallback;
    }

    const trimmed = url.trim();
    if (trimmed === '') {
        return fallback;
    }

    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
        return trimmed;
    }

    try {
        const parsed = new URL(trimmed, typeof window !== 'undefined' ? window.location.origin : 'http://localhost');

        return `${parsed.pathname}${parsed.search}` || fallback;
    } catch {
        return fallback || trimmed;
    }
}
