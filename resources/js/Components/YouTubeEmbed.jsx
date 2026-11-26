import { useEffect, useRef, useState } from 'react';

/**
 * Lazy-loads a privacy-enhanced YouTube iframe when near the viewport.
 */
export default function YouTubeEmbed({ embedUrl, title = 'YouTube video', className = '' }) {
    const wrapRef = useRef(null);
    const [active, setActive] = useState(false);

    useEffect(() => {
        if (!embedUrl || active) {
            return undefined;
        }

        const node = wrapRef.current;
        if (!node || typeof IntersectionObserver === 'undefined') {
            setActive(true);
            return undefined;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    setActive(true);
                    observer.disconnect();
                }
            },
            { rootMargin: '160px 0px' },
        );

        observer.observe(node);

        return () => observer.disconnect();
    }, [active, embedUrl]);

    if (!embedUrl) {
        return (
            <div className={`flex h-full w-full items-center justify-center bg-black text-sm text-white/70 ${className}`.trim()}>
                Video unavailable
            </div>
        );
    }

    return (
        <div ref={wrapRef} className={`relative h-full w-full overflow-hidden bg-black ${className}`.trim()}>
            {active ? (
                <iframe
                    title={title}
                    src={embedUrl}
                    className="absolute inset-0 h-full w-full border-0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowFullScreen
                    loading="lazy"
                    referrerPolicy="strict-origin-when-cross-origin"
                />
            ) : (
                <div
                    className="absolute inset-0 flex items-center justify-center bg-[linear-gradient(160deg,#070c18_0%,#0b132b_55%,#111e3e_100%)]"
                    aria-hidden
                >
                    <span className="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-white/80">
                        Loading video…
                    </span>
                </div>
            )}
        </div>
    );
}
