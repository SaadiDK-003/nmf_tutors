import { useEffect, useRef, useState } from 'react';
import YouTubeEmbed from './YouTubeEmbed';

function TestimonialCard({ item }) {
    return (
        <article className="flex h-full flex-col overflow-hidden rounded-[1.5rem] border border-slate-200 bg-[#070c18] shadow-[0_24px_60px_-36px_rgba(15,23,42,0.45)]">
            <div className="relative h-[min(52vh,22rem)] w-full overflow-hidden bg-black sm:h-[min(48vh,24rem)]">
                <YouTubeEmbed embedUrl={item.embed_url} title={`${item.name} testimonial`} />
            </div>
            <div className="flex flex-1 flex-col border-t border-white/10 bg-[#0b132b] px-5 py-4">
                <h3 className="font-display text-lg font-semibold text-white">{item.name}</h3>
                {item.detail ? (
                    <p className="mt-0.5 text-sm font-medium text-cyan-300/90">{item.detail}</p>
                ) : null}
                {item.quote ? (
                    <p className="mt-2 text-sm leading-relaxed text-slate-300">“{item.quote}”</p>
                ) : null}
            </div>
        </article>
    );
}

function NavButton({ direction, disabled, onClick }) {
    const isPrev = direction === 'prev';

    return (
        <button
            type="button"
            disabled={disabled}
            onClick={onClick}
            className="inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-slate-800 bg-slate-900 text-white shadow-md transition hover:border-sky-700 hover:bg-sky-700 disabled:pointer-events-none disabled:border-slate-300 disabled:bg-slate-200 disabled:text-slate-400 disabled:shadow-none"
            aria-label={isPrev ? 'Previous testimonials' : 'Next testimonials'}
        >
            <svg viewBox="0 0 24 24" className="h-6 w-6" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden>
                {isPrev ? (
                    <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                ) : (
                    <path strokeLinecap="round" strokeLinejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                )}
            </svg>
        </button>
    );
}

function slideWidthFor(scroller) {
    const slide = scroller.querySelector('[data-testimonial-slide]');
    if (!slide) {
        return scroller.clientWidth;
    }

    const styles = window.getComputedStyle(scroller);
    const gap = Number.parseFloat(styles.columnGap || styles.gap || '0') || 0;

    return slide.getBoundingClientRect().width + gap;
}

export default function TestimonialsCarousel({ items = [] }) {
    const wrapRef = useRef(null);
    const scrollerRef = useRef(null);
    const [canPrev, setCanPrev] = useState(false);
    const [canNext, setCanNext] = useState(false);
    const [pageCount, setPageCount] = useState(1);
    const [activePage, setActivePage] = useState(0);

    useEffect(() => {
        const scroller = scrollerRef.current;
        if (!scroller) {
            return undefined;
        }

        const update = () => {
            const maxScroll = Math.max(0, scroller.scrollWidth - scroller.clientWidth);
            const left = scroller.scrollLeft;
            const step = slideWidthFor(scroller);
            const pages = step > 0 ? Math.max(1, Math.round(maxScroll / step) + 1) : 1;
            const page = step > 0 ? Math.round(left / step) : 0;

            setCanPrev(left > 4);
            setCanNext(left < maxScroll - 4);
            setPageCount(pages);
            setActivePage(Math.min(pages - 1, Math.max(0, page)));
        };

        update();
        scroller.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);

        const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(update) : null;
        observer?.observe(scroller);

        return () => {
            scroller.removeEventListener('scroll', update);
            window.removeEventListener('resize', update);
            observer?.disconnect();
        };
    }, [items.length]);

    if (items.length === 0) {
        return null;
    }

    const scrollByDir = (dir) => {
        const scroller = scrollerRef.current;
        if (!scroller) {
            return;
        }

        scroller.scrollBy({ left: dir * slideWidthFor(scroller), behavior: 'smooth' });
    };

    const goToPage = (page) => {
        const scroller = scrollerRef.current;
        if (!scroller) {
            return;
        }

        scroller.scrollTo({ left: page * slideWidthFor(scroller), behavior: 'smooth' });
    };

    return (
        <div ref={wrapRef} className="testimonials-carousel mt-10">
            <div className="mb-5 flex items-center justify-end gap-2">
                <NavButton direction="prev" disabled={!canPrev} onClick={() => scrollByDir(-1)} />
                <NavButton direction="next" disabled={!canNext} onClick={() => scrollByDir(1)} />
            </div>

            <div
                ref={scrollerRef}
                className="flex snap-x snap-mandatory gap-5 overflow-x-auto overscroll-x-contain pb-2 [-ms-overflow-style:none] [scrollbar-width:none] sm:gap-[22px] lg:gap-6 [&::-webkit-scrollbar]:hidden"
            >
                {items.map((item) => (
                    <div
                        key={item.id}
                        data-testimonial-slide
                        className="w-full shrink-0 snap-start sm:w-[calc((100%-22px)/2)] lg:w-[calc((100%-3rem)/3)]"
                    >
                        <TestimonialCard item={item} />
                    </div>
                ))}
            </div>

            {pageCount > 1 ? (
                <div className="mt-6 flex items-center justify-center gap-2" role="tablist" aria-label="Testimonials pages">
                    {Array.from({ length: pageCount }, (_, index) => (
                        <button
                            key={index}
                            type="button"
                            role="tab"
                            aria-selected={index === activePage}
                            aria-label={`Go to slide ${index + 1}`}
                            onClick={() => goToPage(index)}
                            className={`h-2.5 w-2.5 rounded-full transition ${
                                index === activePage ? 'scale-110 bg-sky-600' : 'bg-slate-300'
                            }`}
                        />
                    ))}
                </div>
            ) : null}
        </div>
    );
}
