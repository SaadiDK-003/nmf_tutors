/** @typedef {'danger' | 'caution' | 'default'} ConfirmTone */

/**
 * @typedef {object} ConfirmOptions
 * @property {string} title
 * @property {string} [message]
 * @property {string} [confirmLabel]
 * @property {string} [cancelLabel]
 * @property {ConfirmTone} [tone]
 */

/** @type {((options: ConfirmOptions) => Promise<boolean>) | null} */
let openConfirm = null;

/**
 * @param {(options: ConfirmOptions) => Promise<boolean>} handler
 * @returns {() => void}
 */
export function registerConfirmDialog(handler) {
    openConfirm = handler;

    return () => {
        if (openConfirm === handler) {
            openConfirm = null;
        }
    };
}

/**
 * Nice in-app confirm (replaces window.confirm).
 *
 * @param {ConfirmOptions} options
 * @returns {Promise<boolean>}
 */
export function confirmDialog(options) {
    if (!openConfirm) {
        if (typeof window !== 'undefined' && typeof window.confirm === 'function') {
            return Promise.resolve(window.confirm([options.title, options.message].filter(Boolean).join('\n\n')));
        }

        return Promise.resolve(false);
    }

    return openConfirm(options);
}
