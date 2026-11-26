function uid(prefix = 'id') {
    return `${prefix}_${Math.random().toString(36).slice(2, 10)}`;
}

export function createTextElement(type = 'heading') {
    const isHeading = type === 'heading';

    return {
        id: uid('el'),
        type,
        text: isHeading ? 'New heading' : 'New paragraph — click to edit this text.',
        style: {
            fontSize: isHeading ? '1.875rem' : '1.125rem',
            fontFamily: isHeading ? 'Fraunces' : 'DM Sans',
            color: '#0f172a',
            textAlign: 'left',
        },
    };
}

/**
 * Move a block within or across column cells.
 * toElementIndex = insert-before index in the destination cell (0..length).
 *
 * @returns {{ cells: array, from: { cellIndex: number, elementIndex: number }|null }}
 */
export function moveElementBetweenCells(cells, fromCellIndex, fromElementIndex, toCellIndex, toElementIndex) {
    if (
        fromCellIndex < 0 ||
        toCellIndex < 0 ||
        fromCellIndex >= cells.length ||
        toCellIndex >= cells.length ||
        fromElementIndex < 0 ||
        fromElementIndex >= cells[fromCellIndex].elements.length
    ) {
        return { cells, from: null };
    }

    // Dropping on either edge of the dragged item is a no-op.
    if (
        fromCellIndex === toCellIndex &&
        (toElementIndex === fromElementIndex || toElementIndex === fromElementIndex + 1)
    ) {
        return {
            cells,
            from: { cellIndex: fromCellIndex, elementIndex: fromElementIndex },
        };
    }

    const next = cells.map((cell) => ({
        ...cell,
        elements: [...cell.elements],
    }));

    const [item] = next[fromCellIndex].elements.splice(fromElementIndex, 1);

    let insertAt = toElementIndex;
    if (fromCellIndex === toCellIndex && fromElementIndex < toElementIndex) {
        insertAt = toElementIndex - 1;
    }

    insertAt = Math.max(0, Math.min(insertAt, next[toCellIndex].elements.length));
    next[toCellIndex].elements.splice(insertAt, 0, item);

    return {
        cells: next,
        from: { cellIndex: toCellIndex, elementIndex: insertAt },
    };
}

/** Nudge a block one step up (-1) or down (+1) within its column. */
export function nudgeElementInCell(cells, cellIndex, elementIndex, direction) {
    const toElementIndex = direction > 0 ? elementIndex + 2 : elementIndex - 1;

    if (toElementIndex < 0 || toElementIndex > cells[cellIndex].elements.length) {
        return { cells, from: { cellIndex, elementIndex } };
    }

    return moveElementBetweenCells(cells, cellIndex, elementIndex, cellIndex, toElementIndex);
}

export function createImageElement() {
    return {
        id: uid('el'),
        type: 'image',
        src: null,
        alt: 'New image',
    };
}

export function createColumnSection(columnCount, insertAfter) {
    const count = Math.min(3, Math.max(1, columnCount));

    return {
        id: uid('sec'),
        type: 'columns',
        insertAfter,
        columns: count,
        cells: Array.from({ length: count }, () => ({
            id: uid('cell'),
            elements: [],
        })),
    };
}

export function ensureCustomSections(blocks) {
    return Array.isArray(blocks?.customSections) ? blocks.customSections : [];
}
