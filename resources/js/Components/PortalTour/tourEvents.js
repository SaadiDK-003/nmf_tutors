export const PORTAL_TOUR_START_EVENT = 'nmf:portal-tour-start';

export function requestPortalTour() {
    if (typeof window === 'undefined') {
        return;
    }

    window.dispatchEvent(new CustomEvent(PORTAL_TOUR_START_EVENT));
}
