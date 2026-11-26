function csrfToken() {
    return decodeURIComponent(
        document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1] ?? '',
    );
}

function headers(guestToken) {
    const result = {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': csrfToken(),
    };

    if (guestToken) {
        result['X-Assistant-Guest-Token'] = guestToken;
    }

    return result;
}

async function parseJson(response) {
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message =
            data?.message ||
            data?.errors?.message?.[0] ||
            (response.status === 429
                ? 'Too many requests. Please wait a moment and try again.'
                : 'Something went wrong. Please try again.');
        const error = new Error(message);
        error.status = response.status;
        error.data = data;
        throw error;
    }

    return data;
}

export async function createConversation(guestToken) {
    const response = await fetch('/assistant/conversations', {
        method: 'POST',
        headers: headers(guestToken),
        credentials: 'same-origin',
        body: JSON.stringify({}),
    });

    return parseJson(response);
}

export async function fetchConversation(uuid, guestToken) {
    const response = await fetch(`/assistant/conversations/${uuid}`, {
        method: 'GET',
        headers: headers(guestToken),
        credentials: 'same-origin',
    });

    return parseJson(response);
}

export async function clearConversation(uuid, guestToken) {
    const response = await fetch(`/assistant/conversations/${uuid}`, {
        method: 'DELETE',
        headers: headers(guestToken),
        credentials: 'same-origin',
    });

    return parseJson(response);
}

export async function sendMessage(uuid, message, guestToken) {
    const response = await fetch(`/assistant/conversations/${uuid}/messages`, {
        method: 'POST',
        headers: headers(guestToken),
        credentials: 'same-origin',
        body: JSON.stringify({ message }),
    });

    return parseJson(response);
}
