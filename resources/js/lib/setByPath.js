/**
 * Immutable nested path update without cloning the entire tree.
 * Avoids tab crashes when CMS color pickers fire frequent updates.
 *
 * @param {unknown} value
 * @param {string} path Dot path, e.g. "heroTitle" or "teachers.0.name"
 * @param {unknown} nextValue
 * @returns {unknown}
 */
export function setByPath(value, path, nextValue) {
    const parts = path.split('.').filter(Boolean);

    if (parts.length === 0) {
        return nextValue;
    }

    function pathKey(part) {
        return Number.isInteger(Number(part)) && part.trim() !== '' ? Number(part) : part;
    }

    function update(node, index) {
        const key = pathKey(parts[index]);
        const isLast = index === parts.length - 1;

        if (Array.isArray(node)) {
            const copy = node.slice();
            copy[key] = isLast ? nextValue : update(node[key], index + 1);
            return copy;
        }

        const objectNode = node && typeof node === 'object' ? node : {};
        return {
            ...objectNode,
            [key]: isLast ? nextValue : update(objectNode[key], index + 1),
        };
    }

    return update(value, 0);
}
