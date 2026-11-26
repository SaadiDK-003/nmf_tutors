/**
 * Lock document scroll while a modal/sheet is open (including iOS Safari).
 * Restores position instantly — does not animate through the page on close.
 *
 * @returns {() => void}
 */
export function lockBodyScroll() {
    const html = document.documentElement;
    const body = document.body;
    const scrollY = window.scrollY;

    const previous = {
        htmlOverflow: html.style.overflow,
        htmlScrollBehavior: html.style.scrollBehavior,
        bodyOverflow: body.style.overflow,
        bodyPosition: body.style.position,
        bodyTop: body.style.top,
        bodyLeft: body.style.left,
        bodyRight: body.style.right,
        bodyWidth: body.style.width,
        bodyPaddingRight: body.style.paddingRight,
    };

    const scrollbarGap = Math.max(0, window.innerWidth - html.clientWidth);

    html.style.overflow = 'hidden';
    body.style.overflow = 'hidden';
    body.style.position = 'fixed';
    body.style.top = `-${scrollY}px`;
    body.style.left = '0';
    body.style.right = '0';
    body.style.width = '100%';

    if (scrollbarGap > 0) {
        body.style.paddingRight = `${scrollbarGap}px`;
    }

    const onTouchMove = (event) => {
        if (event.target instanceof Element && event.target.closest('[data-scroll-lock-scrollable]')) {
            return;
        }

        event.preventDefault();
    };

    document.addEventListener('touchmove', onTouchMove, { passive: false });

    return () => {
        document.removeEventListener('touchmove', onTouchMove);

        // Disable CSS smooth scrolling so restore does not animate the full page.
        html.style.scrollBehavior = 'auto';

        html.style.overflow = previous.htmlOverflow;
        body.style.overflow = previous.bodyOverflow;
        body.style.position = previous.bodyPosition;
        body.style.top = previous.bodyTop;
        body.style.left = previous.bodyLeft;
        body.style.right = previous.bodyRight;
        body.style.width = previous.bodyWidth;
        body.style.paddingRight = previous.bodyPaddingRight;

        window.scrollTo({ top: scrollY, left: 0, behavior: 'instant' });

        html.style.scrollBehavior = previous.htmlScrollBehavior;
    };
}
