import { useEffect, useRef, useState } from 'react';
import { sameOriginAsset } from '../lib/brandAssets';

/**
 * Attach large MP4s only when near the viewport, then load metadata so the
 * first frame appears (without pulling every video during initial page paint).
 */
export default function LazyMediaVideo({
    src,
    className = '',
    controls = true,
    playsInline = true,
    controlsList = 'nodownload',
    children,
}) {
    const wrapRef = useRef(null);
    const [active, setActive] = useState(false);
    const mediaSrc = sameOriginAsset(src, '');

    useEffect(() => {
        if (!mediaSrc || active) {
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
    }, [active, mediaSrc]);

    // #t=0.001 forces a decode of the opening frame so cards are not black voids.
    const playbackSrc = mediaSrc ? `${mediaSrc}#t=0.001` : '';

    return (
        <div ref={wrapRef} className={`relative h-full w-full overflow-hidden bg-black ${className}`.trim()}>
            {active && playbackSrc ? (
                <video
                    className="absolute inset-0 h-full w-full object-cover object-top"
                    controls={controls}
                    playsInline={playsInline}
                    preload="metadata"
                    controlsList={controlsList}
                    src={playbackSrc}
                >
                    {children}
                </video>
            ) : (
                <div
                    className="absolute inset-0 flex items-center justify-center bg-[linear-gradient(160deg,#070c18_0%,#0b132b_55%,#111e3e_100%)]"
                    aria-hidden
                >
                    <span className="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-white/80">
                        Loading preview…
                    </span>
                </div>
            )}
        </div>
    );
}
