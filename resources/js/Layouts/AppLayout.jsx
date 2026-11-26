import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Bell,
    BookOpen,
    Calendar,
    ChevronDown,
    CircleHelp,
    ClipboardList,
    Cpu,
    FileSearch,
    FileText,
    GraduationCap,
    Inbox,
    LayoutDashboard,
    List,
    LogOut,
    Menu,
    Newspaper,
    PanelLeftClose,
    PanelLeftOpen,
    Send,
    Settings,
    Table2,
    User,
    Users,
    X,
} from 'lucide-react';
import { lazy, Suspense, useEffect, useLayoutEffect, useRef, useState } from 'react';
import FlashToast from '../Components/FlashToast';
import PortalAssistantWidget from '../Components/PortalAssistant/PortalAssistantWidget';
import { requestPortalTour } from '../Components/PortalTour/tourEvents';
import PortalVisitSkeleton from '../Components/PortalVisitSkeleton';
import PostClassAttendanceModal from '../Components/PostClassAttendanceModal';
import { initials } from '../Components/ui';
import { sameOriginAsset } from '../lib/brandAssets';

const PortalTourHost = lazy(() => import('../Components/PortalTour/PortalTourHost'));

const SIDEBAR_KEY = 'nmf.sidebar.expanded';

function visitPathname(target) {
    if (!target) {
        return '';
    }

    try {
        if (typeof target === 'string' && target.startsWith('http')) {
            return new URL(target).pathname;
        }

        if (typeof target === 'object' && target.pathname) {
            return String(target.pathname);
        }

        const asString = String(target);

        return asString.startsWith('/') ? asString.split('?')[0] : `/${asString.split('?')[0]}`;
    } catch {
        return '';
    }
}

function isPortalVisitPath(pathname) {
    if (!pathname) {
        return false;
    }

    return (
        pathname === '/dashboard' ||
        pathname.startsWith('/admin') ||
        pathname.startsWith('/teacher') ||
        pathname.startsWith('/student') ||
        pathname.startsWith('/progress') ||
        pathname.startsWith('/assignments') ||
        pathname.startsWith('/resources') ||
        pathname.startsWith('/notifications') ||
        pathname.startsWith('/support') ||
        pathname.startsWith('/force-change-password')
    );
}

const icons = {
    dashboard: LayoutDashboard,
    users: Users,
    user: User,
    courses: BookOpen,
    calendar: Calendar,
    settings: Settings,
    system: Cpu,
    alerts: Bell,
    help: CircleHelp,
    fields: Table2,
    forms: ClipboardList,
    options: List,
    audit: FileSearch,
    mail: Send,
    cms: Newspaper,
    blog: FileText,
    inbox: Inbox,
    learning: GraduationCap,
    chevron: ChevronDown,
    logout: LogOut,
    collapse: PanelLeftClose,
    expand: PanelLeftOpen,
    menu: Menu,
    close: X,
};

function Icon({ name, className = 'h-5 w-5' }) {
    const LucideIcon = icons[name];

    if (!LucideIcon) {
        return null;
    }

    return <LucideIcon className={className} strokeWidth={1.5} aria-hidden="true" />;
}

const navByRole = {
    admin: [
        { type: 'link', href: '/dashboard', label: 'Dashboard', icon: 'dashboard' },
        {
            type: 'group',
            id: 'people',
            label: 'People',
            icon: 'users',
            children: [
                { href: '/admin/users', label: 'Accounts', icon: 'users' },
                { href: '/admin/admins', label: 'Admins', icon: 'users' },
                { href: '/admin/teacher-applications', label: 'Teacher applicants', icon: 'users', minPhase: 3, badgeKey: 'teacher_applicants' },
                { href: '/admin/student-applications', label: 'Student applicants', icon: 'users', minPhase: 3, badgeKey: 'student_applicants' },
                { href: '/admin/enrollment-requests', label: 'Enrollments', icon: 'inbox', minPhase: 3, requiresPublicSite: true },
            ],
        },
        {
            type: 'group',
            id: 'learning',
            label: 'Learning',
            icon: 'learning',
            children: [
                { href: '/admin/courses', label: 'Courses', icon: 'courses' },
                { href: '/admin/sessions', label: 'Scheduling', icon: 'calendar' },
                { href: '/admin/resources', label: 'Resources', icon: 'courses', minPhase: 3 },
                { href: '/assignments', label: 'Assignments', icon: 'blog', minPhase: 3 },
                { href: '/progress', label: 'Progress', icon: 'calendar', minPhase: 3 },
                { href: '/resources', label: 'Library', icon: 'blog', minPhase: 3 },
            ],
        },
        {
            type: 'group',
            id: 'ops',
            label: 'Operations',
            icon: 'inbox',
            children: [
                { href: '/support', label: 'Support', icon: 'inbox', minPhase: 3, badgeKey: 'support' },
                { href: '/admin/reports', label: 'Reports', icon: 'dashboard', minPhase: 3 },
                { href: '/admin/class-attendance', label: 'Class attendance', icon: 'calendar', minPhase: 3 },
                { href: '/admin/cms/contacts', label: 'Contact inbox', icon: 'inbox', minPhase: 2, requiresPublicSite: true },
            ],
        },
        {
            type: 'group',
            id: 'website',
            label: 'Website',
            icon: 'cms',
            children: [
                { href: '/admin/cms/pages', label: 'Pages', icon: 'cms', capability: 'cms', minPhase: 2, requiresPublicSite: true },
                { href: '/admin/cms/hero-banners', label: 'Hero banners', icon: 'cms', capability: 'cms', minPhase: 2, requiresPublicSite: true },
                { href: '/admin/cms/faqs', label: 'FAQs', icon: 'cms', capability: 'cms', minPhase: 2, requiresPublicSite: true },
                { href: '/admin/cms/testimonials', label: 'Testimonials', icon: 'cms', capability: 'cms', minPhase: 2, requiresPublicSite: true },
                { href: '/admin/cms/teachers', label: 'Teachers', icon: 'cms', capability: 'cms', minPhase: 2, requiresPublicSite: true },
                { href: '/admin/cms/blog', label: 'Blog', icon: 'blog', capability: 'cms', minPhase: 2, requiresPublicSite: true },
            ],
        },
        {
            type: 'group',
            id: 'system',
            label: 'System',
            icon: 'system',
            children: [
                { href: '/admin/custom-fields', label: 'Fields', icon: 'fields', capability: 'fields', minPhase: 2 },
                { href: '/admin/registration-forms', label: 'Registration forms', icon: 'forms', capability: 'fields', minPhase: 2 },
                { href: '/admin/registration-catalogs', label: 'Registration options', icon: 'options', capability: 'fields', minPhase: 2 },
                { href: '/admin/audit-logs', label: 'Audit logs', icon: 'audit', capability: 'audit', minPhase: 3 },
                { href: '/admin/system-health', label: 'System health', icon: 'system', capability: 'system' },
                { href: '/admin/settings', label: 'Settings', icon: 'settings', capability: 'settings' },
                { href: '/admin/email-notifications', label: 'Email Notifications', icon: 'mail', capability: 'settings' },
                { href: '/admin/assistant-articles', label: 'Assistant articles', icon: 'inbox', capability: 'settings' },
                { href: '/admin/developer', label: 'Developer', icon: 'settings', requiresDeveloperPortal: true },
            ],
        },
    ],
    teacher: [
        { type: 'link', href: '/dashboard', label: 'Dashboard', icon: 'dashboard' },
        {
            type: 'group',
            id: 'teaching',
            label: 'Teaching',
            icon: 'learning',
            children: [
                { href: '/teacher/sessions', label: 'Timetable', icon: 'calendar' },
                { href: '/teacher/availability', label: 'Availability', icon: 'calendar' },
                { href: '/assignments', label: 'Assignments', icon: 'blog', minPhase: 3 },
                { href: '/progress', label: 'Progress', icon: 'calendar', minPhase: 3 },
                { href: '/teacher/resources', label: 'Resources', icon: 'courses', minPhase: 3 },
                { href: '/resources', label: 'Library', icon: 'blog', minPhase: 3 },
            ],
        },
        { type: 'link', href: '/support', label: 'Support', icon: 'inbox', minPhase: 3, badgeKey: 'support' },
    ],
    developer: [
        { type: 'link', href: '/admin/developer', label: 'Developer', icon: 'settings', requiresDeveloperPortal: true },
    ],
    student: [
        { type: 'link', href: '/dashboard', label: 'Dashboard', icon: 'dashboard' },
        {
            type: 'group',
            id: 'learning',
            label: 'Learning',
            icon: 'learning',
            children: [
                { href: '/student/schedule', label: 'Timetable', icon: 'calendar' },
                { href: '/assignments', label: 'Assignments', icon: 'blog', minPhase: 3 },
                { href: '/progress', label: 'Progress', icon: 'calendar', minPhase: 3 },
                { href: '/resources', label: 'Resources', icon: 'blog', minPhase: 3 },
            ],
        },
    ],
};

function linkIsVisible(link, capabilities, features, canAccessDeveloperPortal = false) {
    const minPhase = link.minPhase ?? 1;

    if ((features?.phase ?? 1) < minPhase) {
        return false;
    }

    if (link.capability && !capabilities[link.capability]) {
        return false;
    }

    if (link.requiresPublicSite && !features?.public_site) {
        return false;
    }

    if (link.requiresDeveloperPortal && !canAccessDeveloperPortal) {
        return false;
    }

    return true;
}

function resolveBadge(navBadges, badgeKey) {
    if (!badgeKey) {
        return 0;
    }

    const value = Number(navBadges?.[badgeKey] ?? 0);

    return Number.isFinite(value) && value > 0 ? value : 0;
}

function filterNav(items, capabilities, features, canAccessDeveloperPortal = false) {
    return items
        .map((item) => {
            if (item.type === 'group') {
                const children = item.children.filter((child) =>
                    linkIsVisible(child, capabilities, features, canAccessDeveloperPortal),
                );

                if (children.length === 0) {
                    return null;
                }

                // Phase 1: a single remaining child becomes a top-level link (less nesting).
                if (children.length === 1 && (features?.phase ?? 1) < 2) {
                    return { type: 'link', ...children[0] };
                }

                return { ...item, children };
            }

            return linkIsVisible(item, capabilities, features, canAccessDeveloperPortal) ? item : null;
        })
        .filter(Boolean);
}

function NavItem({ href, label, icon, active, expanded, badge, nested = false, onNavigate }) {
    return (
        <Link
            href={href}
            onClick={onNavigate}
            title={!expanded ? label : undefined}
            className={`group relative flex items-center gap-3 rounded-xl text-sm font-medium transition ${
                nested ? 'px-3 py-2' : 'px-3 py-2.5'
            } ${
                active
                    ? 'bg-white/12 text-white shadow-[inset_0_0_0_1px_rgba(0,212,254,0.4),0_8px_20px_-16px_rgba(0,212,254,0.55)]'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white'
            } ${expanded ? '' : 'justify-center px-2'}`}
        >
            <span className={`relative shrink-0 ${active ? 'text-cyan-300' : 'text-slate-400 group-hover:text-cyan-200'}`}>
                <Icon name={icon} className={nested ? 'h-4 w-4' : 'h-5 w-5'} />
                {!expanded && badge > 0 && (
                    <span className="absolute -right-1.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-bold text-slate-950">
                        {badge}
                    </span>
                )}
            </span>
            {expanded && (
                <>
                    <span className="truncate">{label}</span>
                    {badge > 0 && (
                        <span className="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-[11px] font-bold text-slate-950">
                            {badge}
                        </span>
                    )}
                </>
            )}
            {active && <span className="absolute inset-y-2 left-0 w-1 rounded-full bg-gradient-to-b from-cyan-300 to-sky-400" />}
        </Link>
    );
}

function NavGroup({ group, expanded, open, onToggle, isActive, onNavigate, flyoutId, onFlyout, navBadges }) {
    const childActive = group.children.some((child) => isActive(child.href));
    const showChildren = expanded ? open : flyoutId === group.id;
    const groupRef = useRef(null);
    const [flyoutPos, setFlyoutPos] = useState({ top: 0, left: 0 });
    const groupBadge = group.children.reduce((sum, child) => sum + resolveBadge(navBadges, child.badgeKey), 0);

    useLayoutEffect(() => {
        if (expanded || !showChildren || !groupRef.current) {
            return;
        }

        const rect = groupRef.current.getBoundingClientRect();
        setFlyoutPos({ top: rect.top, left: rect.right });
    }, [expanded, showChildren, group.id]);

    return (
        <div
            ref={groupRef}
            className="relative"
            onMouseEnter={() => {
                if (!expanded) {
                    onFlyout(group.id);
                }
            }}
            onMouseLeave={() => {
                if (!expanded) {
                    onFlyout(null);
                }
            }}
        >
            <button
                type="button"
                onClick={() => {
                    if (expanded) {
                        onToggle(group.id);
                    } else {
                        onFlyout(flyoutId === group.id ? null : group.id);
                    }
                }}
                title={!expanded ? group.label : undefined}
                aria-expanded={showChildren}
                className={`group relative flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition ${
                    childActive
                        ? 'bg-white/10 text-white shadow-[inset_0_0_0_1px_rgba(0,212,254,0.25)]'
                        : 'text-slate-300 hover:bg-white/5 hover:text-white'
                } ${expanded ? '' : 'justify-center px-2'}`}
            >
                <span
                    className={`relative shrink-0 ${childActive ? 'text-cyan-300' : 'text-slate-400 group-hover:text-cyan-200'}`}
                >
                    <Icon name={group.icon} />
                    {!expanded && groupBadge > 0 && (
                        <span className="absolute -right-1.5 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-bold text-slate-950">
                            {groupBadge}
                        </span>
                    )}
                </span>
                {expanded && (
                    <>
                        <span className="truncate">{group.label}</span>
                        {groupBadge > 0 && (
                            <span className="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 text-[11px] font-bold text-slate-950">
                                {groupBadge}
                            </span>
                        )}
                        <Icon
                            name="chevron"
                            className={`h-4 w-4 shrink-0 text-slate-400 transition duration-200 ${groupBadge > 0 ? 'ml-1' : 'ml-auto'} ${open ? 'rotate-180' : ''}`}
                        />
                    </>
                )}
                {childActive && <span className="absolute inset-y-2 left-0 w-0.5 rounded-full bg-cyan-400" />}
            </button>

            {expanded && open && (
                <div className="mt-1 space-y-0.5 border-l border-white/10 py-1 pl-3 ml-4">
                    {group.children.map((child) => (
                        <NavItem
                            key={child.href}
                            href={child.href}
                            label={child.label}
                            icon={child.icon}
                            active={isActive(child.href)}
                            expanded
                            nested
                            badge={resolveBadge(navBadges, child.badgeKey)}
                            onNavigate={onNavigate}
                        />
                    ))}
                </div>
            )}

            {!expanded && showChildren && (
                <div className="fixed z-[60] pl-2" style={{ top: flyoutPos.top, left: flyoutPos.left }}>
                    <div className="w-52 rounded-2xl border border-white/10 bg-brand-navy p-2 shadow-2xl">
                        <div className="mb-1 px-2 py-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">{group.label}</div>
                        <div className="space-y-0.5">
                            {group.children.map((child) => (
                                <NavItem
                                    key={child.href}
                                    href={child.href}
                                    label={child.label}
                                    icon={child.icon}
                                    active={isActive(child.href)}
                                    expanded
                                    nested
                                    badge={resolveBadge(navBadges, child.badgeKey)}
                                    onNavigate={onNavigate}
                                />
                            ))}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}

function SidebarContent({
    brand,
    auth,
    items,
    unread,
    navBadges,
    expanded,
    isActive,
    openGroups,
    onToggleGroup,
    flyoutId,
    onFlyout,
    onNavigate,
    onToggleExpand,
    showDesktopToggle,
    publicSiteEnabled = false,
}) {
    return (
        <div className="flex h-full flex-col">
            <div className={`flex items-center gap-3 border-b border-white/10 px-3 py-4 ${expanded ? '' : 'justify-center'}`}>
                <Link href="/dashboard" onClick={onNavigate} className="flex min-w-0 items-center gap-2.5" title={brand.site_name}>
                    <img
                        src={sameOriginAsset(brand.logo_url, '/logo.webp')}
                        alt={brand.site_name}
                        className={`object-contain transition ${expanded ? 'h-9 w-auto max-w-[148px]' : 'h-8 w-8'}`}
                    />
                </Link>
            </div>

            <nav
                className={`flex-1 space-y-1 px-2 py-4 ${expanded ? 'overflow-y-auto' : 'overflow-visible'}`}
                data-tour="sidebar-nav"
            >
                {items.map((item) =>
                    item.type === 'group' ? (
                        <NavGroup
                            key={item.id}
                            group={item}
                            expanded={expanded}
                            open={Boolean(openGroups[item.id])}
                            onToggle={onToggleGroup}
                            isActive={isActive}
                            onNavigate={onNavigate}
                            flyoutId={flyoutId}
                            onFlyout={onFlyout}
                            navBadges={navBadges}
                        />
                    ) : (
                        <NavItem
                            key={item.href}
                            href={item.href}
                            label={item.label}
                            icon={item.icon}
                            active={isActive(item.href)}
                            expanded={expanded}
                            badge={resolveBadge(navBadges, item.badgeKey)}
                            onNavigate={onNavigate}
                        />
                    ),
                )}
                <div data-tour="sidebar-alerts">
                    <NavItem
                        href="/notifications"
                        label="Alerts"
                        icon="alerts"
                        active={isActive('/notifications')}
                        expanded={expanded}
                        badge={unread}
                        onNavigate={onNavigate}
                    />
                </div>
                {auth.user?.role === 'teacher' || auth.user?.role === 'student' ? (
                    <button
                        type="button"
                        data-tour="sidebar-help"
                        onClick={() => {
                            onNavigate?.();
                            requestPortalTour();
                        }}
                        title={!expanded ? 'Help' : undefined}
                        className={`group relative flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white ${
                            expanded ? '' : 'justify-center px-2'
                        }`}
                    >
                        <span className="relative shrink-0 text-slate-400 group-hover:text-cyan-200">
                            <Icon name="help" />
                        </span>
                        {expanded ? <span className="truncate">Help</span> : null}
                    </button>
                ) : null}
                {auth.user?.role === 'admin' ? (
                    <NavItem
                        href="/admin/profile"
                        label="My Profile"
                        icon="user"
                        active={isActive('/admin/profile')}
                        expanded={expanded}
                        onNavigate={onNavigate}
                    />
                ) : null}
            </nav>

            <div className="mt-auto space-y-2 border-t border-white/10 p-3">
                <div className={`flex items-center gap-3 rounded-xl bg-white/5 p-2.5 ${expanded ? '' : 'justify-center'}`}>
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sky-400 to-cyan-500 text-xs font-bold text-slate-950">
                        {initials(auth.user?.name)}
                    </div>
                    {expanded && (
                        <div className="min-w-0">
                            <div className="truncate text-sm font-semibold text-white">{auth.user?.name}</div>
                            <div className="truncate text-xs text-cyan-300/90">{auth.user?.role_label}</div>
                        </div>
                    )}
                </div>

                {publicSiteEnabled && (
                    <Link
                        href="/"
                        onClick={onNavigate}
                        title={!expanded ? 'View website' : undefined}
                        className={`flex w-full items-center gap-3 rounded-xl border border-cyan-400/20 bg-cyan-400/10 px-3 py-2.5 text-sm font-medium text-cyan-100 transition hover:border-cyan-300/40 hover:bg-cyan-400/15 ${
                            expanded ? '' : 'justify-center px-2'
                        }`}
                    >
                        <Icon name="cms" />
                        {expanded && <span>View website</span>}
                    </Link>
                )}

                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    onClick={onNavigate}
                    title={!expanded ? 'Log out' : undefined}
                    className={`flex w-full items-center gap-3 rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-sm font-medium text-slate-200 transition hover:border-rose-400/30 hover:bg-rose-500/10 hover:text-rose-100 ${
                        expanded ? '' : 'justify-center px-2'
                    }`}
                >
                    <Icon name="logout" />
                    {expanded && <span>Log out</span>}
                </Link>

                {showDesktopToggle && (
                    <button
                        type="button"
                        onClick={onToggleExpand}
                        className={`flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white ${
                            expanded ? '' : 'justify-center px-2'
                        }`}
                        aria-label={expanded ? 'Collapse sidebar' : 'Expand sidebar'}
                    >
                        <Icon name={expanded ? 'collapse' : 'expand'} />
                        {expanded && <span>Collapse</span>}
                    </button>
                )}
            </div>
        </div>
    );
}

export default function AppLayout({ children, title }) {
    const { auth, notifications, navBadges, brand, features, publicSiteEnabled, canAccessDeveloperPortal } =
        usePage().props;
    const { url } = usePage();
    const capabilities = auth.user?.capabilities ?? {};
    const items = filterNav(
        navByRole[auth.user?.role] ?? [],
        capabilities,
        features,
        Boolean(canAccessDeveloperPortal),
    );
    const unread = notifications?.unread_count ?? 0;
    const badges = navBadges ?? {};
    const faviconUrl = sameOriginAsset(brand.favicon_url, '/favicon.png');

    const [expanded, setExpanded] = useState(true);
    const [mobileOpen, setMobileOpen] = useState(false);
    const [openGroups, setOpenGroups] = useState({});
    const [flyoutId, setFlyoutId] = useState(null);
    const [visitPending, setVisitPending] = useState(false);
    const [visitTargetUrl, setVisitTargetUrl] = useState('');

    const isActive = (href) => {
        if (href === '/dashboard') {
            return url === '/dashboard';
        }

        if (href === '/resources') {
            return url === '/resources' || url.startsWith('/resources/');
        }

        return url === href || url.startsWith(`${href}/`);
    };

    useEffect(() => {
        const saved = window.localStorage.getItem(SIDEBAR_KEY);
        if (saved !== null) {
            setExpanded(saved === '1');
        }
    }, []);

    useEffect(() => {
        let showTimer = null;

        const clearShowTimer = () => {
            if (showTimer) {
                clearTimeout(showTimer);
                showTimer = null;
            }
        };

        const finishVisit = () => {
            clearShowTimer();
            setVisitPending(false);
            setVisitTargetUrl('');
        };

        const offStart = router.on('start', (event) => {
            const visit = event?.detail?.visit;
            if (visit?.prefetch) {
                return;
            }

            // Partial reloads (polls, only/except) should not flash a full-page skeleton.
            if ((visit?.only?.length ?? 0) > 0 || (visit?.except?.length ?? 0) > 0) {
                return;
            }

            const nextUrl = visit?.url?.pathname || visit?.url || window.location.pathname;
            const pathname = visitPathname(nextUrl);

            // Leaving the portal (e.g. View website) should not flash a portal skeleton.
            if (!isPortalVisitPath(pathname)) {
                return;
            }

            setVisitTargetUrl(pathname || String(nextUrl));
            clearShowTimer();
            showTimer = setTimeout(() => setVisitPending(true), 150);
        });

        const offFinish = router.on('finish', finishVisit);
        const offNetwork = router.on('networkError', finishVisit);
        const offHttp = router.on('httpException', finishVisit);

        return () => {
            clearShowTimer();
            offStart();
            offFinish();
            offNetwork();
            offHttp();
        };
    }, []);

    useEffect(() => {
        window.localStorage.setItem(SIDEBAR_KEY, expanded ? '1' : '0');
        if (expanded) {
            setFlyoutId(null);
        }
    }, [expanded]);

    useEffect(() => {
        setMobileOpen(false);
        setFlyoutId(null);

        const next = {};
        items.forEach((item) => {
            if (item.type === 'group' && item.children.some((child) => isActive(child.href))) {
                next[item.id] = true;
            }
        });
        setOpenGroups(next);
    }, [url]);

    const toggleExpanded = () => setExpanded((value) => !value);

    const toggleGroup = (id) => {
        setOpenGroups((current) => ({
            ...current,
            [id]: !current[id],
        }));
    };

    const sidebarProps = {
        brand,
        auth,
        items,
        unread,
        navBadges: badges,
        isActive,
        openGroups,
        onToggleGroup: toggleGroup,
        flyoutId,
        onFlyout: setFlyoutId,
        publicSiteEnabled: Boolean(publicSiteEnabled),
    };

    return (
        <div className="min-h-screen text-slate-900">
            <Head title={title}>
                <link rel="icon" href={faviconUrl} />
                <link rel="apple-touch-icon" href={faviconUrl} />
            </Head>

            <FlashToast />

            {/* Desktop sidebar */}
            <aside
                className={`fixed inset-y-0 left-0 z-40 hidden overflow-visible border-r border-white/10 bg-brand-navy text-white shadow-[12px_0_40px_-24px_rgba(7,12,24,0.9)] transition-[width] duration-300 ease-out lg:flex lg:flex-col ${
                    expanded ? 'w-64' : 'w-[4.5rem]'
                }`}
            >
                <SidebarContent
                    {...sidebarProps}
                    expanded={expanded}
                    onToggleExpand={toggleExpanded}
                    showDesktopToggle
                />
            </aside>

            {/* Mobile drawer */}
            {mobileOpen && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <button
                        type="button"
                        className="absolute inset-0 bg-slate-950/50 backdrop-blur-sm"
                        aria-label="Close menu"
                        onClick={() => setMobileOpen(false)}
                    />
                    <aside className="absolute inset-y-0 left-0 flex w-72 flex-col border-r border-white/10 bg-brand-navy text-white shadow-2xl">
                        <div className="absolute right-3 top-3">
                            <button
                                type="button"
                                onClick={() => setMobileOpen(false)}
                                className="rounded-xl p-2 text-slate-300 transition hover:bg-white/10 hover:text-white"
                                aria-label="Close sidebar"
                            >
                                <Icon name="close" />
                            </button>
                        </div>
                        <SidebarContent
                            {...sidebarProps}
                            expanded
                            onNavigate={() => setMobileOpen(false)}
                            showDesktopToggle={false}
                        />
                    </aside>
                </div>
            )}

            <div className={`flex min-h-screen flex-col transition-[padding] duration-300 ease-out ${expanded ? 'lg:pl-64' : 'lg:pl-[4.5rem]'}`}>
                <header className="sticky top-0 z-30 border-b border-slate-200/80 bg-white/75 shadow-[0_8px_30px_-24px_rgba(15,23,42,0.25)] backdrop-blur-xl">
                    <div className="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                        <div className="flex min-w-0 items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setMobileOpen(true)}
                                className="inline-flex rounded-xl border border-slate-200/90 bg-white p-2 text-slate-600 shadow-xs transition hover:border-sky-200 hover:bg-sky-50/60 hover:text-sky-700 lg:hidden"
                                aria-label="Open sidebar"
                            >
                                <Icon name="menu" />
                            </button>
                            <button
                                type="button"
                                onClick={toggleExpanded}
                                className="hidden rounded-xl border border-slate-200/90 bg-white p-2 text-slate-600 shadow-xs transition hover:border-sky-200 hover:bg-sky-50/60 hover:text-sky-700 lg:inline-flex"
                                aria-label={expanded ? 'Collapse sidebar' : 'Expand sidebar'}
                            >
                                <Icon name={expanded ? 'collapse' : 'expand'} />
                            </button>
                            <div className="min-w-0 lg:hidden">
                                <div className="truncate text-sm font-semibold text-slate-900">{brand.site_name}</div>
                            </div>
                            {title ? (
                                <div className="hidden min-w-0 border-l border-slate-200/90 pl-3 lg:block">
                                    <div className="truncate text-sm font-semibold text-slate-800">{title}</div>
                                    <div className="text-[11px] font-medium uppercase tracking-[0.12em] text-slate-400">
                                        Workspace
                                    </div>
                                </div>
                            ) : null}
                        </div>

                        <div className="flex items-center gap-3">
                            <Link
                                href="/notifications"
                                className="relative inline-flex rounded-xl border border-slate-200/90 bg-white p-2 text-slate-600 shadow-xs transition hover:border-sky-200 hover:bg-sky-50/60 hover:text-sky-700"
                                aria-label="Alerts"
                            >
                                <Icon name="alerts" />
                                {unread > 0 && (
                                    <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-bold text-slate-950">
                                        {unread}
                                    </span>
                                )}
                            </Link>
                            {auth.user?.role === 'admin' && (
                                <Link
                                    href="/admin/profile"
                                    className="inline-flex rounded-xl border border-slate-200/90 bg-white p-2 text-slate-600 shadow-xs transition hover:border-sky-200 hover:bg-sky-50/60 hover:text-sky-700"
                                    aria-label="My profile"
                                >
                                    <Icon name="user" />
                                </Link>
                            )}
                            <div className="hidden items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/90 py-1.5 pl-3 pr-1.5 shadow-xs sm:flex">
                                <div className="text-right">
                                    <div className="text-sm font-semibold text-slate-900">{auth.user?.name}</div>
                                    <div className="text-xs text-slate-500">{auth.user?.role_label}</div>
                                </div>
                                <div className="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-sky-400 to-cyan-500 text-xs font-bold text-slate-950 ring-2 ring-white">
                                    {initials(auth.user?.name)}
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main className="fade-in mx-auto w-full max-w-screen-2xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    <div className="portal-surface relative p-4 sm:p-6 lg:p-8">
                        <div className={visitPending ? 'invisible' : undefined}>{children}</div>
                        {visitPending ? <PortalVisitSkeleton targetUrl={visitTargetUrl || url} /> : null}
                    </div>
                </main>

                <footer className="mt-auto border-t border-slate-200/80 bg-white/75 py-4 backdrop-blur-sm">
                    <div className="mx-auto flex max-w-screen-2xl flex-col items-center gap-1 px-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
                        <div className="font-semibold text-slate-700">{brand.site_name}</div>
                        <div>{brand.tagline || 'Where Learning Meets Success!'}</div>
                        <div className="text-slate-400">
                            {brand.footer_text || 'Live tutoring with clear schedules and focused learning.'}
                        </div>
                        {brand.support_email ? (
                            <a href={`mailto:${brand.support_email}`} className="text-sky-600 hover:text-sky-700">
                                {brand.support_email}
                            </a>
                        ) : null}
                    </div>
                </footer>
            </div>
            <PostClassAttendanceModal />
            <PortalAssistantWidget />
            {auth.user?.role === 'teacher' || auth.user?.role === 'student' ? (
                <Suspense fallback={null}>
                    <PortalTourHost />
                </Suspense>
            ) : null}
        </div>
    );
}
