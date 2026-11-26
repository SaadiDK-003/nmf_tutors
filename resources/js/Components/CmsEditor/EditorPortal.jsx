import { useLayoutEffect, useState } from 'react';
import { createPortal } from 'react-dom';

/**
 * Renders children into document.body with fixed coords under the anchor,
 * so popovers are never trapped under later page sections.
 */
export default function EditorPortal({ anchorRef, open, children, width = 288, offset = 8 }) {
    const [coords, setCoords] = useState(null);

    useLayoutEffect(() => {
        if (!open || !anchorRef?.current) {
            setCoords(null);
            return;
        }

        function place() {
            const rect = anchorRef.current.getBoundingClientRect();
            const panelWidth = width;
            const estimatedHeight = 320;
            const spaceBelow = window.innerHeight - rect.bottom;
            const showAbove = spaceBelow < estimatedHeight && rect.top > spaceBelow;

            let left = rect.left + rect.width / 2 - panelWidth / 2;
            left = Math.max(12, Math.min(left, window.innerWidth - panelWidth - 12));

            const top = showAbove
                ? Math.max(12, rect.top - estimatedHeight - offset)
                : Math.min(window.innerHeight - 12, rect.bottom + offset);

            setCoords({ top, left, width: panelWidth, showAbove });
        }

        place();
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);

        return () => {
            window.removeEventListener('resize', place);
            window.removeEventListener('scroll', place, true);
        };
    }, [open, anchorRef, width, offset]);

    if (!open || !coords || typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div
            className="pointer-events-none fixed inset-0 z-[200]"
            data-cms-editor-portal
        >
            <div
                className="pointer-events-auto"
                style={{
                    position: 'fixed',
                    top: coords.top,
                    left: coords.left,
                    width: coords.width,
                    zIndex: 201,
                }}
            >
                {children}
            </div>
        </div>,
        document.body,
    );
}
