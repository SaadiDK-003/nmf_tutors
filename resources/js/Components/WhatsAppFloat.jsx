function digitsOnly(phone) {
    return String(phone || '').replace(/\D+/g, '');
}

export default function WhatsAppFloat({
    enabled,
    phone,
    position = 'right',
    hoverText = 'Chat with us',
    defaultMessage = '',
}) {
    const digits = digitsOnly(phone);

    if (!enabled || !digits) {
        return null;
    }

    const isLeft = position === 'left';
    const label = hoverText?.trim() || 'Chat with us';
    const message = String(defaultMessage || '').trim();
    const href = message
        ? `https://wa.me/${digits}?text=${encodeURIComponent(message)}`
        : `https://wa.me/${digits}`;

    return (
        <div
            className={`fixed bottom-5 z-50 sm:bottom-6 ${isLeft ? 'left-4 sm:left-6' : 'right-4 sm:right-6'}`}
        >
            <a
                href={href}
                target="_blank"
                rel="noopener noreferrer"
                aria-label={label}
                className="group relative flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-[0_18px_40px_-16px_rgba(37,211,102,0.85)] transition hover:scale-105 hover:bg-[#1ebe57] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#25D366]/60 focus-visible:ring-offset-2"
            >
                <svg viewBox="0 0 24 24" className="h-7 w-7" fill="currentColor" aria-hidden>
                    <path d="M12.04 2C6.58 2 2.15 6.37 2.15 11.75c0 2.07.6 4 1.64 5.63L2 22l4.8-1.55a10.1 10.1 0 0 0 5.24 1.45h.01c5.46 0 9.89-4.37 9.89-9.75S17.5 2 12.04 2Zm0 17.8h-.01a8.3 8.3 0 0 1-4.22-1.16l-.3-.18-2.85.92.93-2.72-.2-.29a8.07 8.07 0 0 1-1.24-4.32c0-4.48 3.7-8.12 8.25-8.12s8.25 3.64 8.25 8.12-3.7 8.12-8.25 8.12Zm4.53-6.07c-.25-.12-1.47-.72-1.7-.8-.23-.09-.4-.12-.56.12-.17.25-.64.8-.79.97-.14.17-.29.19-.54.07-.25-.12-1.05-.38-2-1.22-.74-.65-1.24-1.46-1.39-1.71-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.17-.25.25-.41.09-.17.04-.31-.02-.43-.06-.12-.56-1.34-.77-1.83-.2-.48-.41-.41-.56-.42h-.48c-.17 0-.43.06-.66.31-.23.25-.87.84-.87 2.05s.89 2.38 1.01 2.54c.12.17 1.75 2.64 4.24 3.7.59.25 1.05.4 1.41.51.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.1-.23-.17-.48-.29Z" />
                </svg>
                <span
                    className={`pointer-events-none absolute top-1/2 hidden -translate-y-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white opacity-0 shadow-lg transition group-hover:opacity-100 sm:block ${
                        isLeft ? 'left-full ml-3' : 'right-full mr-3'
                    }`}
                >
                    {label}
                </span>
            </a>
        </div>
    );
}
