import { useEffect, useRef, useState } from 'react';

/**
 * Photo with a light pulse skeleton while loading and a quiet fallback on error.
 * Avoids flashing alt text in empty gray boxes.
 */
export default function SoftPhoto({
    src,
    alt = '',
    className = '',
    imgClassName = 'object-cover',
    skeletonClassName = '',
}) {
    const resolvedSrc = src ? String(src) : '';
    const [status, setStatus] = useState(resolvedSrc ? 'loading' : 'error');
    const imgRef = useRef(null);

    useEffect(() => {
        if (!resolvedSrc) {
            setStatus('error');

            return;
        }

        setStatus('loading');
        const img = imgRef.current;
        if (img?.complete && img.naturalWidth > 0) {
            setStatus('ready');
        }
    }, [resolvedSrc]);

    if (!resolvedSrc || status === 'error') {
        return (
            <div
                className={`h-full w-full bg-[linear-gradient(160deg,#e8eef5_0%,#f4f7fb_45%,#dbe7f3_100%)] ${className}`}
                aria-hidden="true"
            />
        );
    }

    return (
        <div className={`relative h-full w-full overflow-hidden ${className}`}>
            {status === 'loading' ? (
                <div
                    className={`absolute inset-0 animate-pulse bg-gradient-to-br from-slate-100 via-slate-50 to-slate-200/80 ${skeletonClassName}`}
                    aria-hidden="true"
                />
            ) : null}
            <img
                ref={imgRef}
                src={resolvedSrc}
                alt={status === 'ready' ? alt : ''}
                className={`h-full w-full transition-opacity duration-300 ${
                    status === 'ready' ? 'opacity-100' : 'opacity-0'
                } ${imgClassName}`.trim()}
                loading="lazy"
                decoding="async"
                onLoad={() => setStatus('ready')}
                onError={() => setStatus('error')}
            />
        </div>
    );
}
