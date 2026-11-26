import { useEffect, useState } from 'react';

const TOUCH_UI_QUERY = '(hover: none) and (pointer: coarse)';

/**
 * True on phones/tablets where opening a text field would summon a soft keyboard.
 */
export default function useTouchUi() {
    const [touchUi, setTouchUi] = useState(() => {
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
            return false;
        }

        return window.matchMedia(TOUCH_UI_QUERY).matches;
    });

    useEffect(() => {
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
            return undefined;
        }

        const media = window.matchMedia(TOUCH_UI_QUERY);
        const sync = () => setTouchUi(media.matches);
        sync();
        media.addEventListener('change', sync);

        return () => media.removeEventListener('change', sync);
    }, []);

    return touchUi;
}
