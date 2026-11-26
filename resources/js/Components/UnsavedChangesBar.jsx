import { RotateCcw, Save } from 'lucide-react';

export default function UnsavedChangesBar({
    processing = false,
    onDiscard,
    saveLabel = 'Save',
    hint = 'Your edits aren’t live yet',
    progress = null,
    className = '',
}) {
    return (
        <div className={`pointer-events-none sticky bottom-5 z-20 flex justify-center ${className}`.trim()}>
            <div
                className="pointer-events-auto relative w-full max-w-xl overflow-hidden rounded-[1.35rem] border border-white/10 bg-brand-navy text-white shadow-[0_28px_80px_-28px_rgba(7,12,24,0.85),0_0_0_1px_rgba(0,212,254,0.12)]"
                style={{ animation: 'fade-in 220ms ease-out' }}
            >
                <div
                    aria-hidden
                    className="pointer-events-none absolute -left-10 top-1/2 h-28 w-28 -translate-y-1/2 rounded-full bg-brand-cyan/25 blur-3xl"
                />
                <div
                    aria-hidden
                    className="pointer-events-none absolute -right-8 -top-10 h-24 w-24 rounded-full bg-sky-500/30 blur-3xl"
                />
                <div className="relative flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-5">
                    <div className="flex min-w-0 items-center gap-3">
                        <span className="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/5 ring-1 ring-white/10">
                            <span className="absolute inline-flex h-2.5 w-2.5 animate-ping rounded-full bg-brand-cyan opacity-50" />
                            <span className="relative h-2 w-2 rounded-full bg-brand-cyan shadow-[0_0_12px_2px_rgba(0,212,254,0.7)]" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-sm font-semibold tracking-tight text-white">Unsaved changes</p>
                            <p className="mt-0.5 truncate text-[11px] text-slate-300/90">
                                {progress ? `Uploading… ${progress.percentage}%` : hint}
                            </p>
                        </div>
                    </div>
                    <div className="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            className="inline-flex items-center gap-1.5 rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:border-white/20 hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan/40 disabled:cursor-not-allowed disabled:opacity-50"
                            disabled={processing}
                            onClick={onDiscard}
                        >
                            <RotateCcw className="h-3.5 w-3.5" strokeWidth={2.25} />
                            Discard
                        </button>
                        <button
                            type="submit"
                            className="inline-flex items-center gap-1.5 rounded-xl bg-brand-azure px-3.5 py-2 text-xs font-semibold text-white shadow-[0_12px_28px_-12px_rgba(2,132,199,0.95)] transition hover:bg-brand-azure-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan/50 disabled:cursor-not-allowed disabled:opacity-60"
                            disabled={processing}
                        >
                            <Save className="h-3.5 w-3.5" strokeWidth={2.25} />
                            {processing ? 'Saving…' : saveLabel}
                        </button>
                    </div>
                </div>
                {progress ? (
                    <div className="h-0.5 w-full bg-white/10">
                        <div
                            className="h-full bg-gradient-to-r from-brand-cyan to-brand-azure transition-[width] duration-300 ease-out"
                            style={{ width: `${progress.percentage}%` }}
                        />
                    </div>
                ) : null}
            </div>
        </div>
    );
}
