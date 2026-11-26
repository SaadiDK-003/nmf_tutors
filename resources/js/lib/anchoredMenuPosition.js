/**
 * Position a fixed, portaled menu against a trigger using the visual viewport
 * so iOS Safari keyboards don't push lists under the soft keyboard.
 *
 * @param {DOMRectReadOnly} triggerRect
 * @param {{
 *   gap?: number,
 *   maxMenuHeight?: number,
 *   viewportPadding?: number,
 *   zIndex?: number,
 *   minWidth?: number,
 * }} [options]
 * @returns {import('react').CSSProperties}
 */
export function computeAnchoredMenuStyle(triggerRect, options = {}) {
    const gap = options.gap ?? 4;
    const maxMenuHeight = options.maxMenuHeight ?? 280;
    const viewportPadding = options.viewportPadding ?? 8;
    const zIndex = options.zIndex ?? 400;
    const minWidth = options.minWidth;

    const visualViewport = window.visualViewport;
    const viewportTop = visualViewport?.offsetTop ?? 0;
    const viewportHeight = visualViewport?.height ?? window.innerHeight;
    const viewportBottom = viewportTop + viewportHeight;

    const spaceBelow = viewportBottom - triggerRect.bottom - viewportPadding;
    const spaceAbove = triggerRect.top - viewportTop - viewportPadding;
    const openUp = spaceBelow < Math.min(maxMenuHeight, 160) && spaceAbove > spaceBelow;
    const available = Math.max(0, (openUp ? spaceAbove : spaceBelow) - gap);
    const maxHeight = Math.min(maxMenuHeight, available);

    return {
        position: 'fixed',
        left: triggerRect.left,
        width: minWidth ? Math.max(triggerRect.width, minWidth) : triggerRect.width,
        zIndex,
        maxHeight,
        ...(openUp
            ? { bottom: window.innerHeight - triggerRect.top + gap, top: 'auto' }
            : { top: triggerRect.bottom + gap, bottom: 'auto' }),
    };
}

/**
 * Keep anchored menus in sync with layout + visual viewport changes (iOS keyboard).
 *
 * @param {() => void} updatePosition
 * @param {{ shouldIgnoreScrollTarget?: (target: EventTarget | null) => boolean }} [options]
 * @returns {() => void} unsubscribe
 */
export function subscribeAnchoredMenuPosition(updatePosition, options = {}) {
    function onScroll(event) {
        if (options.shouldIgnoreScrollTarget?.(event.target)) {
            return;
        }

        updatePosition();
    }

    window.addEventListener('resize', updatePosition);
    window.addEventListener('scroll', onScroll, true);

    const visualViewport = window.visualViewport;
    visualViewport?.addEventListener('resize', updatePosition);
    visualViewport?.addEventListener('scroll', updatePosition);

    return () => {
        window.removeEventListener('resize', updatePosition);
        window.removeEventListener('scroll', onScroll, true);
        visualViewport?.removeEventListener('resize', updatePosition);
        visualViewport?.removeEventListener('scroll', updatePosition);
    };
}
