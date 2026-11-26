import { usePage } from '@inertiajs/react';
import { Bot, MessageCircle, Minimize2, RotateCcw, Send, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { clearConversation, createConversation, sendMessage } from './assistantApi';
import { formatAssistantText } from './formatAssistantText';

const STORAGE_PREFIX = 'nmf-assistant';

const SUGGESTIONS = {
    student: [
        'How do I join my live class?',
        'How do I open my timetable?',
        'How do I request a makeup class?',
        'Where do I find my assignments?',
    ],
    teacher: [
        'How do I manage my availability?',
        'How do I open my timetable?',
        'How do I mark student attendance?',
        'How do I open a support ticket?',
    ],
};

const WELCOME =
    "Hello! I'm your NMF Portal Assistant. I can help you navigate the portal, manage your classes, and understand platform features. What would you like help with today?";

function storageKey(role, suffix) {
    return `${STORAGE_PREFIX}:${role}:${suffix}`;
}

function digitsOnly(phone) {
    return String(phone || '').replace(/\D+/g, '');
}

function whatsappHref(brand) {
    const digits = digitsOnly(brand?.whatsapp_phone);
    if (!brand?.whatsapp_enabled || !digits) {
        return null;
    }

    const message = String(brand.whatsapp_default_message || '').trim();
    return message
        ? `https://wa.me/${digits}?text=${encodeURIComponent(message)}`
        : `https://wa.me/${digits}`;
}

function SuggestionList({ items, busy, onAsk, label = 'Related questions' }) {
    if (!items?.length) {
        return null;
    }

    return (
        <div className="space-y-2">
            <p className="text-[10px] font-semibold uppercase tracking-[0.08em] text-slate-500">{label}</p>
            <div className="flex flex-col gap-1.5">
                {items.map((item) => (
                    <button
                        key={item}
                        type="button"
                        className="rounded-xl border border-white/10 bg-white/[0.03] px-3 py-2.5 text-left text-[13px] text-slate-200 transition hover:border-brand-cyan/35 hover:bg-white/[0.07] hover:text-white disabled:opacity-60"
                        onClick={() => onAsk(item)}
                        disabled={busy}
                    >
                        {item}
                    </button>
                ))}
            </div>
        </div>
    );
}

export default function PortalAssistantWidget() {
    const { assistant, brand } = usePage().props;
    const enabled = Boolean(assistant?.enabled);
    const role = assistant?.role === 'teacher' ? 'teacher' : 'student';

    const [open, setOpen] = useState(false);
    const [minimized, setMinimized] = useState(false);
    const [conversationUuid, setConversationUuid] = useState(null);
    const [messages, setMessages] = useState([]);
    const [draft, setDraft] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [showFallbackCta, setShowFallbackCta] = useState(false);
    const [followUps, setFollowUps] = useState([]);
    const listRef = useRef(null);
    const latestReplyRef = useRef(null);

    const suggestions = SUGGESTIONS[role] ?? SUGGESTIONS.student;
    const supportHref = useMemo(() => whatsappHref(brand), [brand]);
    const panelOpen = open && !minimized;
    const latestMessage = messages.length > 0 ? messages[messages.length - 1] : null;

    useEffect(() => {
        if (!enabled) {
            return;
        }

        try {
            setConversationUuid(window.localStorage.getItem(storageKey(role, 'uuid')));
        } catch {
            // ignore storage failures
        }
    }, [enabled, role]);

    useEffect(() => {
        if (!panelOpen || !listRef.current) {
            return;
        }

        const list = listRef.current;

        // While waiting, keep the thinking indicator in view.
        if (busy) {
            list.scrollTop = list.scrollHeight;
            return;
        }

        // After a reply, focus the start of that answer — not Related questions below it.
        const reply = latestReplyRef.current;
        if (reply && latestMessage?.role === 'assistant') {
            const listRect = list.getBoundingClientRect();
            const replyRect = reply.getBoundingClientRect();
            const nextTop = list.scrollTop + (replyRect.top - listRect.top) - 10;
            list.scrollTo({ top: Math.max(0, nextTop), behavior: 'smooth' });
            return;
        }

        if (latestMessage?.role === 'user') {
            list.scrollTop = list.scrollHeight;
        }
    }, [messages, panelOpen, busy, latestMessage]);

    if (!enabled) {
        return null;
    }

    const persistSession = (uuid) => {
        setConversationUuid(uuid);

        try {
            if (uuid) {
                window.localStorage.setItem(storageKey(role, 'uuid'), uuid);
            }
        } catch {
            // ignore
        }
    };

    const ensureConversation = async () => {
        if (conversationUuid) {
            return conversationUuid;
        }

        const data = await createConversation();
        persistSession(data.conversation.uuid);
        return data.conversation.uuid;
    };

    const ask = async (text) => {
        const question = String(text || '').trim();
        if (!question || busy) {
            return;
        }

        setBusy(true);
        setError('');
        setShowFallbackCta(false);
        setFollowUps([]);
        setDraft('');
        setMessages((current) => [
            ...current,
            { id: `local-${Date.now()}`, role: 'user', content: question },
        ]);

        try {
            const uuid = await ensureConversation();
            const data = await sendMessage(uuid, question);

            setMessages((current) => [
                ...current,
                {
                    id: data.message.id,
                    role: 'assistant',
                    content: data.message.content,
                },
            ]);

            if (data.used_fallback) {
                setShowFallbackCta(true);
                setFollowUps([]);
            } else {
                setFollowUps(Array.isArray(data.follow_ups) ? data.follow_ups : []);
            }
        } catch (err) {
            setError(err?.message || 'Could not send your message.');
            setShowFallbackCta(true);
            setFollowUps([]);
        } finally {
            setBusy(false);
        }
    };

    const onClear = async () => {
        if (busy) {
            return;
        }

        setBusy(true);
        setError('');
        try {
            if (conversationUuid) {
                await clearConversation(conversationUuid);
            }
            setMessages([]);
            setFollowUps([]);
            setShowFallbackCta(false);
        } catch (err) {
            setError(err?.message || 'Could not clear the conversation.');
        } finally {
            setBusy(false);
        }
    };

    const closePanel = () => {
        setOpen(false);
        setMinimized(false);
    };

    const canSend = !busy && draft.trim().length >= 2;

    return (
        <div className="pointer-events-none fixed bottom-4 right-4 z-50 flex flex-col items-end gap-3 sm:bottom-5 sm:right-5">
            {panelOpen ? (
                <div
                    className="pointer-events-auto flex h-[min(34rem,calc(100dvh-6.5rem))] w-[min(24rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-white/10 bg-brand-navy text-white shadow-[0_28px_80px_-28px_rgba(7,12,24,0.85)]"
                    style={{ animation: 'fade-in 220ms ease-out' }}
                    role="dialog"
                    aria-label="NMF AI Assistant"
                >
                    <div className="relative shrink-0 border-b border-white/10 bg-white/[0.03] px-3.5 py-3">
                        <div
                            aria-hidden
                            className="pointer-events-none absolute -left-6 top-0 h-16 w-16 rounded-full bg-brand-cyan/15 blur-2xl"
                        />
                        <div className="relative flex items-center justify-between gap-2">
                            <div className="flex min-w-0 items-center gap-3">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-azure/20 ring-1 ring-brand-cyan/30">
                                    <Bot className="h-4 w-4 text-brand-cyan" strokeWidth={2} />
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-semibold tracking-tight">NMF AI Assistant</p>
                                    <p className="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-400">
                                        <span className="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                                        Online · portal help
                                    </p>
                                </div>
                            </div>
                            <div className="flex shrink-0 items-center">
                                <button
                                    type="button"
                                    className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan/40 disabled:opacity-50"
                                    aria-label="Clear conversation"
                                    title="Clear conversation"
                                    onClick={onClear}
                                    disabled={busy}
                                >
                                    <RotateCcw className="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan/40"
                                    aria-label="Minimize"
                                    title="Minimize"
                                    onClick={() => setMinimized(true)}
                                >
                                    <Minimize2 className="h-3.5 w-3.5" />
                                </button>
                                <button
                                    type="button"
                                    className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/50"
                                    aria-label="Close assistant"
                                    title="Close"
                                    onClick={closePanel}
                                >
                                    <X className="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div ref={listRef} className="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain px-3.5 py-3.5">
                        <div className="rounded-xl bg-white/[0.06] px-3.5 py-3 text-[13px] leading-relaxed text-slate-100">
                            {WELCOME}
                        </div>

                        {messages.length === 0 ? (
                            <SuggestionList items={suggestions} busy={busy} onAsk={ask} label="Try asking" />
                        ) : null}

                        {messages.map((message, index) => {
                            const isLatestAssistant =
                                message.role === 'assistant' && index === messages.length - 1;

                            return (
                                <div
                                    key={message.id}
                                    ref={isLatestAssistant ? latestReplyRef : null}
                                    className={`max-w-[90%] rounded-xl px-3.5 py-2.5 text-[13px] leading-relaxed ${
                                        message.role === 'user'
                                            ? 'ml-auto whitespace-pre-wrap bg-brand-azure text-white'
                                            : 'bg-white/[0.06] text-slate-100'
                                    }`}
                                >
                                    {message.role === 'assistant'
                                        ? formatAssistantText(message.content)
                                        : message.content}
                                </div>
                            );
                        })}

                        {!busy && followUps.length > 0 ? (
                            <SuggestionList items={followUps} busy={busy} onAsk={ask} label="Related questions" />
                        ) : null}

                        {busy ? (
                            <div className="inline-flex items-center gap-2 rounded-xl bg-white/[0.06] px-3.5 py-2.5 text-xs text-slate-300">
                                <span className="flex gap-1">
                                    <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-brand-cyan [animation-delay:-0.2s]" />
                                    <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-brand-cyan [animation-delay:-0.1s]" />
                                    <span className="h-1.5 w-1.5 animate-bounce rounded-full bg-brand-cyan" />
                                </span>
                                Thinking…
                            </div>
                        ) : null}

                        {error ? <p className="text-xs text-amber-300">{error}</p> : null}

                        {showFallbackCta && supportHref ? (
                            <a
                                href={supportHref}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center justify-center rounded-lg bg-[#25D366] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#1ebe57]"
                            >
                                Chat on WhatsApp
                            </a>
                        ) : null}
                    </div>

                    <form
                        className="shrink-0 border-t border-white/10 bg-white/[0.02] p-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            ask(draft);
                        }}
                    >
                        <div className="flex h-11 items-center gap-2 rounded-xl border border-white/10 bg-white/[0.06] py-1.5 pl-3 pr-1.5 transition focus-within:border-brand-cyan/40 focus-within:ring-2 focus-within:ring-brand-cyan/15">
                            <input
                                type="text"
                                value={draft}
                                onChange={(event) => setDraft(event.target.value)}
                                placeholder="Ask about the portal…"
                                className="h-full min-w-0 flex-1 border-0 bg-transparent text-sm text-white outline-none placeholder:text-slate-500"
                                disabled={busy}
                                autoComplete="off"
                                maxLength={2000}
                            />
                            <button
                                type="submit"
                                disabled={!canSend}
                                className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-azure text-white transition hover:bg-brand-azure-hover disabled:cursor-not-allowed disabled:bg-white/10 disabled:text-slate-500"
                                aria-label="Send"
                            >
                                <Send className="h-3.5 w-3.5" strokeWidth={2.25} />
                            </button>
                        </div>
                        <p className="mt-1.5 px-0.5 text-[10px] text-slate-500">Press Enter to send</p>
                    </form>
                </div>
            ) : null}

            {!panelOpen ? (
                <button
                    type="button"
                    onClick={() => {
                        setOpen(true);
                        setMinimized(false);
                    }}
                    className="pointer-events-auto group relative flex h-14 w-14 items-center justify-center rounded-full bg-brand-azure text-white shadow-[0_18px_40px_-16px_rgba(2,132,199,0.9)] transition hover:scale-105 hover:bg-brand-azure-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan/60 focus-visible:ring-offset-2"
                    aria-label="Ask AI Assistant"
                >
                    <span className="absolute inset-0 animate-ping rounded-full bg-brand-cyan/25" />
                    <MessageCircle className="relative h-6 w-6" />
                    <span className="pointer-events-none absolute right-full top-1/2 mr-3 hidden -translate-y-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white opacity-0 shadow-lg transition group-hover:opacity-100 sm:block">
                        Ask AI Assistant
                    </span>
                </button>
            ) : null}
        </div>
    );
}
