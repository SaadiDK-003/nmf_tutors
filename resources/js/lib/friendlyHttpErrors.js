/**
 * Plain-language copy for failed requests (non-Inertia responses / network failures).
 *
 * @param {number|null} status
 * @param {'http'|'network'} kind
 * @returns {{ title: string, message: string, hint?: string }}
 */
export function friendlyHttpError(status = null, kind = 'http') {
    if (kind === 'network') {
        return {
            title: 'Connection problem',
            message: 'We could not reach the server. Check your internet connection and try again.',
            hint: 'If you were uploading a file, it was not saved — you can try again once you are back online.',
        };
    }

    switch (status) {
        case 401:
            return {
                title: 'Please sign in again',
                message: 'Your session ended. Sign in and then retry what you were doing.',
            };
        case 403:
            return {
                title: 'Access not allowed',
                message: 'You do not have permission to do that. If you think this is a mistake, ask an administrator for help.',
            };
        case 404:
            return {
                title: 'Not found',
                message: 'That page or item is missing or was moved. Go back and try another option.',
            };
        case 408:
        case 504:
            return {
                title: 'That took too long',
                message: 'The request timed out. Try again — if you are uploading a large file, use a smaller one or a steadier connection.',
            };
        case 413:
            return {
                title: 'File is too large',
                message: 'The file you chose is bigger than we can accept right now.',
                hint: 'For videos, keep the file under 200MB (phone recordings are fine if they are not too long). Try compressing the video or choosing a shorter clip.',
            };
        case 419:
            return {
                title: 'Page expired',
                message: 'This form sat open too long for security. Refresh the page, then try again.',
            };
        case 422:
            return {
                title: 'Please check the form',
                message: 'Some fields need attention. Fix the highlighted items and submit again.',
            };
        case 429:
            return {
                title: 'Slow down for a moment',
                message: 'Too many attempts were made in a short time. Wait a few seconds, then try again.',
            };
        case 500:
        case 502:
        case 503:
            return {
                title: 'Something went wrong on our side',
                message: 'We hit an unexpected problem. Your last action may not have been saved — please try again in a moment.',
            };
        default:
            return {
                title: 'Something went wrong',
                message: 'We could not finish that request. Please try again. If it keeps happening, contact support.',
                hint: status ? `Reference code: ${status}` : undefined,
            };
    }
}
