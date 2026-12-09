import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { sameOriginAsset } from '../../lib/brandAssets';
import { cmsImageMaxLabel } from '../../lib/uploadHints';
import EditorPortal from './EditorPortal';

function SoftImageFrame({ src, alt, imgClassName, placeholderClassName, priority }) {
    const resolvedSrc = src ? sameOriginAsset(src, src) : '';
    const [status, setStatus] = useState(resolvedSrc ? 'loading' : 'empty');
    const imgRef = useRef(null);

    useEffect(() => {
        if (!resolvedSrc) {
            setStatus('empty');

            return;
        }

        setStatus('loading');
        const img = imgRef.current;
        if (img?.complete && img.naturalWidth > 0) {
            setStatus('ready');
        }
    }, [resolvedSrc]);

    if (!resolvedSrc) {
        return (
            <div
                className={`flex h-full w-full items-end bg-[linear-gradient(160deg,#070c18_0%,#0b132b_50%,#111e3e_100%)] p-6 ${placeholderClassName}`}
            >
                <div className="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-md">
                    <div className="text-xs font-semibold uppercase tracking-wide text-cyan-300">NMF Tutors</div>
                    <div className="mt-1 font-display text-xl font-semibold text-white">{alt || 'Add an image'}</div>
                </div>
            </div>
        );
    }

    if (status === 'error') {
        return (
            <div
                className={`h-full w-full bg-[linear-gradient(160deg,#e8eef5_0%,#f4f7fb_45%,#dbe7f3_100%)] ${placeholderClassName}`}
                aria-hidden="true"
            />
        );
    }

    return (
        <div className="relative h-full w-full">
            {status === 'loading' ? (
                <div
                    className="absolute inset-0 animate-pulse bg-gradient-to-br from-slate-100 via-slate-50 to-slate-200/90"
                    aria-hidden="true"
                />
            ) : null}
            <img
                ref={imgRef}
                src={resolvedSrc}
                alt={status === 'ready' ? alt || '' : ''}
                className={`h-full w-full object-cover transition-opacity duration-300 ${
                    status === 'ready' ? 'opacity-100' : 'opacity-0'
                } ${imgClassName}`.trim()}
                loading={priority ? 'eager' : 'lazy'}
                fetchPriority={priority ? 'high' : 'auto'}
                decoding="async"
                onLoad={() => setStatus('ready')}
                onError={() => setStatus('error')}
            />
        </div>
    );
}

export default function EditableImage({
    value,
    editing,
    onChange,
    className = '',
    imgClassName = '',
    placeholderClassName = '',
    uploadUrl = '/admin/cms/front-pages/about/image',
    slot = 'heroImage',
    /** Full-bleed cover (e.g. home hero background) — no rounded card chrome. */
    fill = false,
    /** Prefer eager load for LCP images such as the home hero. */
    priority = false,
}) {
    const { uploadLimits } = usePage().props;
    const cmsMax = cmsImageMaxLabel(uploadLimits);
    const [open, setOpen] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState(null);
    const inputRef = useRef(null);
    const wrapRef = useRef(null);

    useEffect(() => {
        if (!editing) {
            setOpen(false);
            setError(null);
        }
    }, [editing]);

    async function handleFile(file) {
        if (!file) {
            return;
        }

        setUploading(true);
        setError(null);

        const body = new FormData();
        body.append('image', file);
        body.append('slot', slot);

        try {
            const response = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(
                        document.cookie
                            .split('; ')
                            .find((row) => row.startsWith('XSRF-TOKEN='))
                            ?.split('=')[1] ?? '',
                    ),
                },
                credentials: 'same-origin',
                body,
            });

            if (!response.ok) {
                throw new Error('Upload failed');
            }

            const data = await response.json();
            onChange({ ...value, src: data.url });
            setOpen(false);
        } catch (err) {
            setError(`Could not upload image. Try a PNG, JPG, or WebP under ${cmsMax}.`);
        } finally {
            setUploading(false);
        }
    }

    const frame = (
        <div
            className={`relative overflow-hidden ${fill ? 'h-full w-full' : ''} ${className}`}
            onClick={
                editing
                    ? (event) => {
                          event.stopPropagation();
                          setOpen(true);
                      }
                    : undefined
            }
        >
            <SoftImageFrame
                src={value?.src}
                alt={value?.alt || ''}
                imgClassName={imgClassName}
                placeholderClassName={placeholderClassName}
                priority={priority}
            />
            {editing && (
                <div className="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-950/25 opacity-0 transition hover:opacity-100">
                    <span className="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 shadow">
                        Change image
                    </span>
                </div>
            )}
        </div>
    );

    if (!editing) {
        return frame;
    }

    return (
        <div ref={wrapRef} className={`relative ${fill ? 'h-full w-full' : ''} ${open ? 'z-[60]' : ''}`}>
            <div
                className={`cursor-pointer ring-offset-2 transition hover:ring-2 hover:ring-cyan-400/70 ${
                    fill ? 'h-full w-full' : 'rounded-3xl'
                } ${open ? 'ring-2 ring-cyan-500' : ''}`}
            >
                {frame}
            </div>
            <EditorPortal anchorRef={wrapRef} open={open} width={320}>
                <div
                    className="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.55)]"
                    onClick={(event) => event.stopPropagation()}
                    onMouseDown={(event) => event.stopPropagation()}
                >
                    <div className="flex items-center justify-between">
                        <div className="text-xs font-semibold uppercase tracking-wide text-slate-500">Image</div>
                        <button
                            type="button"
                            className="rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:bg-slate-100"
                            onClick={() => setOpen(false)}
                        >
                            Close
                        </button>
                    </div>
                    <label className="mt-3 block text-xs font-medium text-slate-600">
                        Alt text
                        <input
                            className="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900"
                            value={value.alt || ''}
                            onChange={(event) => onChange({ ...value, alt: event.target.value })}
                        />
                    </label>
                    <input
                        ref={inputRef}
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        className="hidden"
                        onChange={(event) => handleFile(event.target.files?.[0])}
                    />
                    <button
                        type="button"
                        disabled={uploading}
                        onClick={() => inputRef.current?.click()}
                        className="mt-3 w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
                    >
                        {uploading ? 'Uploading…' : 'Upload new image'}
                    </button>
                    {error && <p className="mt-2 text-xs text-rose-600">{error}</p>}
                </div>
            </EditorPortal>
        </div>
    );
}
