/**
 * Page keys and step definitions for teacher/student portal tours.
 * Targets use [data-tour="…"] selectors; missing targets are skipped at runtime.
 */

export function resolveTourPageKey(pathname) {
    const path = String(pathname || '').split('?')[0];

    if (path === '/dashboard') {
        return 'dashboard';
    }

    if (path.startsWith('/teacher/sessions')) {
        return 'teacher-sessions';
    }

    if (path.startsWith('/teacher/availability')) {
        return 'teacher-availability';
    }

    if (path.startsWith('/teacher/resources')) {
        return 'teacher-resources';
    }

    if (path.startsWith('/student/schedule')) {
        return 'student-schedule';
    }

    if (path.startsWith('/notifications')) {
        return 'notifications';
    }

    if (path.startsWith('/assignments/')) {
        return 'assignment-show';
    }

    if (path.startsWith('/assignments')) {
        return 'assignments';
    }

    if (path.startsWith('/progress/')) {
        return 'progress-show';
    }

    if (path.startsWith('/progress')) {
        return 'progress';
    }

    if (path.startsWith('/resources')) {
        return 'resources';
    }

    if (path.startsWith('/support/')) {
        return 'support-show';
    }

    if (path.startsWith('/support')) {
        return 'support';
    }

    return null;
}

/** Sidebar / Alerts tips only on the first-login dashboard tour — not on every Help replay. */
const dashboardChrome = [
    {
        target: 'sidebar-nav',
        title: 'Your menu',
        body: 'Use the sidebar to move between dashboard, classes, and learning tools.',
    },
    {
        target: 'sidebar-alerts',
        title: 'Alerts',
        body: 'Class reminders and important updates show up here. The badge counts unread items.',
    },
];

const pageHeader = {
    target: 'page-header',
    title: 'This page',
    body: 'The title and short description tell you what you can do here.',
};

const tours = {
    teacher: {
        dashboard: [
            ...dashboardChrome,
            {
                ...pageHeader,
                body: 'This is your home base — courses you teach and classes that are live now.',
            },
            {
                target: 'dashboard-courses',
                title: 'Assigned courses',
                body: 'Courses an admin assigned to you appear in this list with enrolled students.',
            },
            {
                target: 'dashboard-live',
                title: 'Live classes',
                body: 'When a class is happening or about to start, join Meet from here.',
            },
            {
                target: 'sidebar-help',
                title: 'Need a refresher?',
                body: 'Click Help any time to replay tips for the page you are on.',
            },
        ],
        'teacher-sessions': [
            {
                ...pageHeader,
                body: 'Your timetable calendar — browse days and open a class for Meet or details.',
            },
            {
                target: 'timetable-calendar',
                title: 'Calendar',
                body: 'Pick a day to see scheduled classes. Live sessions are highlighted.',
            },
        ],
        'teacher-availability': [
            {
                ...pageHeader,
                body: 'Set when you are free so admins can schedule classes that fit your week.',
            },
            {
                target: 'availability-form',
                title: 'Your availability',
                body: 'Update preferred days and times, then save so scheduling stays accurate.',
            },
        ],
        assignments: [
            {
                ...pageHeader,
                body: 'Create and track homework for your students from this list.',
            },
            {
                target: 'assignments-list',
                title: 'Assignments',
                body: 'Open an assignment to review submissions or share feedback.',
            },
        ],
        'assignment-show': [
            {
                ...pageHeader,
                body: 'You are viewing one assignment — details, attachments, and student work.',
            },
        ],
        progress: [
            {
                ...pageHeader,
                body: 'Lesson notes and attendance review for classes you teach. Attendance usually fills in from Join Meet.',
            },
            {
                target: 'progress-list',
                title: 'Session progress',
                body: 'Open a class to add notes or correct an attendance mark if needed.',
            },
        ],
        'progress-show': [
            {
                ...pageHeader,
                body: 'Add lesson notes here, or adjust attendance if a Join Meet mark needs correcting.',
            },
        ],
        resources: [
            {
                ...pageHeader,
                body: 'Shared library materials students can download for their courses.',
            },
            {
                target: 'resources-list',
                title: 'Library',
                body: 'Browse and download resources published for your classes.',
            },
        ],
        'teacher-resources': [
            {
                ...pageHeader,
                body: 'Upload and manage learning files for the courses you teach.',
            },
            {
                target: 'resources-list',
                title: 'Your resources',
                body: 'Add materials here so students can find them in the library.',
            },
        ],
        support: [
            {
                ...pageHeader,
                body: 'Open a support conversation if you need help from the team.',
            },
            {
                target: 'support-list',
                title: 'Support tickets',
                body: 'Track open conversations and replies in this list.',
            },
        ],
        'support-show': [
            {
                ...pageHeader,
                body: 'Reply in this thread — the team will follow up here.',
            },
        ],
        notifications: [
            {
                ...pageHeader,
                body: 'All class alerts and portal notices in one place.',
            },
            {
                target: 'notifications-list',
                title: 'Your alerts',
                body: 'Open an alert for details, or mark items read when you are done.',
            },
        ],
    },
    student: {
        dashboard: [
            ...dashboardChrome,
            {
                ...pageHeader,
                body: 'Your learning home — enrolled courses and classes you can join now.',
            },
            {
                target: 'dashboard-courses',
                title: 'Your courses',
                body: 'Courses you are enrolled in show here with your instructor.',
            },
            {
                target: 'dashboard-live',
                title: 'Live classes',
                body: 'When a class is live or join opens, use Join Meet from this list.',
            },
            {
                target: 'sidebar-help',
                title: 'Need a refresher?',
                body: 'Click Help any time to replay tips for the page you are on.',
            },
        ],
        'student-schedule': [
            {
                ...pageHeader,
                body: 'Your class timetable — see what is coming up and join when it is time.',
            },
            {
                target: 'timetable-calendar',
                title: 'Calendar',
                body: 'Select a day to review your schedule. Live classes stand out clearly.',
            },
        ],
        assignments: [
            {
                ...pageHeader,
                body: 'Homework and tasks from your teachers live here.',
            },
            {
                target: 'assignments-list',
                title: 'Assignments',
                body: 'Open an item to read instructions and submit your work.',
            },
        ],
        'assignment-show': [
            {
                ...pageHeader,
                body: 'One assignment — follow the instructions and submit before the due time.',
            },
        ],
        progress: [
            {
                ...pageHeader,
                body: 'Class notes and attendance from sessions you attended.',
            },
            {
                target: 'progress-list',
                title: 'Progress',
                body: 'Open a class to review what was covered and any teacher notes.',
            },
        ],
        'progress-show': [
            {
                ...pageHeader,
                body: 'Details and notes for this class session.',
            },
        ],
        resources: [
            {
                ...pageHeader,
                body: 'Download materials your teachers shared for your courses.',
            },
            {
                target: 'resources-list',
                title: 'Resources',
                body: 'Find files here and download what you need for class.',
            },
        ],
        notifications: [
            {
                ...pageHeader,
                body: 'Reminders and updates about your classes.',
            },
            {
                target: 'notifications-list',
                title: 'Your alerts',
                body: 'Open an alert for details, or mark items read when you are done.',
            },
        ],
    },
};

export function getTourSteps(role, pageKey) {
    if (!role || !pageKey) {
        return [];
    }

    return tours[role]?.[pageKey] ?? [];
}

export function hasTourSteps(role, pageKey) {
    return getTourSteps(role, pageKey).length > 0;
}
