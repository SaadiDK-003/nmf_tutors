import { useState } from 'react';
import { Form, Link, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge, EmptyState, MeetButton, PageHeader, buttonClass, secondaryButtonClass } from '../../Components/ui';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';

function openNotification(item) {
    if (item.is_missed) {
        if (!item.read_at) {
            router.post(`/notifications/${item.id}/read`);
        }
        return;
    }

    if (item.action_url) {
        router.post(`/notifications/${item.id}/read?follow=1`);
        return;
    }

    if (!item.read_at) {
        router.post(`/notifications/${item.id}/read`);
    }
}

function AlertCard({ item, muted = false }) {
    return (
        <li
            className={`rounded-xl border p-4 transition ${
                muted
                    ? 'border-slate-200/70 bg-slate-50/80 opacity-80'
                    : !item.read_at
                      ? 'border-sky-200 bg-sky-50/60'
                      : 'border-slate-200/80 bg-white/70'
            }`}
        >
            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div className="min-w-0 flex-1 space-y-1.5">
                    <div className="flex flex-wrap items-center gap-2">
                        {!item.read_at && !muted && <span className="h-2 w-2 rounded-full bg-amber-500" />}
                        <div className={`font-semibold ${muted ? 'text-slate-500' : 'text-slate-900'}`}>{item.title}</div>
                        {!item.read_at && !muted && (
                            <Badge variant="gold">
                                New{item.count > 1 ? ` · ${item.count}` : ''}
                            </Badge>
                        )}
                        {item.read_at && item.count > 1 && <Badge variant="slate">{item.count}</Badge>}
                        {muted && <Badge variant="rose">Missed</Badge>}
                    </div>
                    <p className={`text-sm ${muted ? 'text-slate-500' : 'text-slate-600'}`}>{item.body}</p>
                    <div className="text-xs font-medium text-slate-400">
                        {new Date(item.created_at).toLocaleString([], {
                            dateStyle: 'medium',
                            timeStyle: 'short',
                        })}
                    </div>
                </div>

                {!muted && (
                    <div className="flex shrink-0 flex-col items-stretch gap-2 sm:items-end">
                        {item.meet_link && <MeetButton href={item.meet_link} />}
                        {!item.meet_link && item.join_url && <MeetButton href={item.join_url} />}
                        {item.action_url && !item.meet_link && !item.join_url && (
                            <button type="button" className={buttonClass} onClick={() => openNotification(item)}>
                                {item.action_label || 'Open'}
                            </button>
                        )}
                        {item.action_url && (item.meet_link || item.join_url) && (
                            <button
                                type="button"
                                className={secondaryButtonClass}
                                onClick={() => openNotification(item)}
                            >
                                {item.action_label || 'Open timetable'}
                            </button>
                        )}
                        {!item.read_at && !item.action_url && !item.meet_link && !item.join_url && (
                            <Form action={`/notifications/${item.id}/read`} method="post"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                                {({ processing }) => (
                                    <button className={secondaryButtonClass} disabled={processing}>
                                        Mark read
                                    </button>
                                )}
                            </Form>
                        )}
                    </div>
                )}

                {muted && !item.read_at && !item.from_timetable && (
                    <Form action={`/notifications/${item.id}/read`} method="post"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                        {({ processing }) => (
                            <button className={secondaryButtonClass} disabled={processing}>
                                Dismiss
                            </button>
                        )}
                    </Form>
                )}
                {muted && item.from_timetable && (
                    <span className="text-xs font-medium text-slate-400">From timetable</span>
                )}
            </div>
        </li>
    );
}

function AlertAccordion({ id, title, description, items, muted = false, emptyTitle, emptyDescription, open, onToggle }) {
    const unread = items.filter((item) => !item.read_at).length;
    const hasUpdates = unread > 0;
    const total = items.length;

    return (
        <section
            className={`overflow-hidden rounded-2xl border transition ${
                hasUpdates
                    ? 'border-amber-300 bg-amber-50/50 shadow-sm shadow-amber-100/60 ring-1 ring-amber-200/70'
                    : 'border-slate-200/90 bg-white/80'
            }`}
        >
            <button
                type="button"
                onClick={() => onToggle(id)}
                className="flex w-full items-center gap-3 px-4 py-3.5 text-left sm:px-5"
                aria-expanded={open}
                aria-controls={`alert-section-${id}`}
            >
                <span
                    className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition ${
                        hasUpdates
                            ? 'bg-amber-500 text-white'
                            : open
                              ? 'bg-sky-100 text-sky-700'
                              : 'bg-slate-100 text-slate-500'
                    }`}
                    aria-hidden
                >
                    {open ? '−' : '+'}
                </span>

                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className={`text-base font-semibold ${hasUpdates ? 'text-amber-950' : 'text-slate-900'}`}>
                            {title}
                        </h2>
                        {hasUpdates && <Badge variant="gold">{unread} new</Badge>}
                    </div>
                    {description && (
                        <p className={`mt-0.5 text-sm ${hasUpdates ? 'text-amber-900/70' : 'text-slate-500'}`}>
                            {description}
                        </p>
                    )}
                </div>

                <div className="flex shrink-0 items-center gap-2">
                    <span
                        className={`inline-flex min-w-8 items-center justify-center rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums ${
                            hasUpdates
                                ? 'bg-amber-500 text-white'
                                : 'bg-slate-100 text-slate-500'
                        }`}
                        title={
                            unread > 0
                                ? `${unread} unread of ${total} alert${total === 1 ? '' : 's'}`
                                : `0 unread${total > 0 ? ` (${total} read)` : ''}`
                        }
                    >
                        {unread}
                    </span>
                    <span className={`text-xs font-medium ${hasUpdates ? 'text-amber-800' : 'text-sky-700'}`}>
                        {open ? 'Hide ▲' : 'Show ▼'}
                    </span>
                </div>
            </button>

            {open && (
                <div id={`alert-section-${id}`} className="border-t border-slate-200/80 bg-white/90 px-4 py-4 sm:px-5">
                    {total === 0 ? (
                        <EmptyState title={emptyTitle} description={emptyDescription} />
                    ) : (
                        <ul className="space-y-3">
                            {items.map((item) => (
                                <AlertCard key={item.id} item={item} muted={muted} />
                            ))}
                        </ul>
                    )}
                </div>
            )}
        </section>
    );
}

function initialOpenSections(upcoming, missed, other) {
    const open = {};
    const sections = [
        ['upcoming', upcoming],
        ['missed', missed],
        ['other', other],
    ];

    let openedAny = false;
    for (const [key, items] of sections) {
        if (items.some((item) => !item.read_at)) {
            open[key] = true;
            openedAny = true;
        }
    }

    if (!openedAny) {
        const firstWithItems = sections.find(([, items]) => items.length > 0);
        if (firstWithItems) {
            open[firstWithItems[0]] = true;
        }
    }

    return open;
}

export default function NotificationsIndex({ upcoming = [], missed = [], other = [] }) {
    const unreadCount = [...upcoming, ...missed, ...other].filter((n) => !n.read_at).length;
    const [openSections, setOpenSections] = useState(() => initialOpenSections(upcoming, missed, other));

    const toggle = (id) => {
        setOpenSections((current) => ({
            ...current,
            [id]: !current[id],
        }));
    };

    return (
        <AppLayout title="Alerts">
            <PageHeader title="Alerts" description="Expand a section to review alerts — unread groups stay highlighted." />

            <div className="mb-5 flex flex-wrap items-center justify-between gap-4">
                <p className="text-sm text-slate-600">
                    {unreadCount > 0
                        ? `${unreadCount} unread alert${unreadCount === 1 ? '' : 's'}`
                        : 'You are all caught up'}
                </p>

                {unreadCount > 0 && (
                    <Form action="/notifications/read-all" method="post"
                                options={{ preserveScroll: true }}
                                onError={() => queueMicrotask(focusFirstFieldError)}>
                        {({ processing }) => (
                            <button className={secondaryButtonClass} disabled={processing}>
                                Mark all as read
                            </button>
                        )}
                    </Form>
                )}
            </div>

            <div className="space-y-3" data-tour="notifications-list">
                <AlertAccordion
                    id="upcoming"
                    title="Upcoming & active"
                    description="Classes still ahead or happening now"
                    items={upcoming}
                    emptyTitle="No upcoming class alerts"
                    emptyDescription="New schedules and reminders will show here."
                    open={Boolean(openSections.upcoming)}
                    onToggle={toggle}
                />

                <AlertAccordion
                    id="missed"
                    title="Missed classes"
                    description="Past classes you can no longer join"
                    items={missed}
                    muted
                    emptyTitle="No missed classes"
                    emptyDescription="Great — nothing overdue in your alerts."
                    open={Boolean(openSections.missed)}
                    onToggle={toggle}
                />

                <AlertAccordion
                    id="other"
                    title="Other alerts"
                    description="Makeup requests, approvals, applications, and system notices"
                    items={other}
                    emptyTitle="No other alerts"
                    emptyDescription="Makeup requests and admin notices will appear here."
                    open={Boolean(openSections.other)}
                    onToggle={toggle}
                />
            </div>

            <div className="mt-6">
                <Link href="/dashboard" className="text-sm font-semibold text-sky-600 transition hover:text-sky-700">
                    ← Back to dashboard
                </Link>
            </div>
        </AppLayout>
    );
}
