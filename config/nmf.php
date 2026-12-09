<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature phase
    |--------------------------------------------------------------------------
    |
    | Controls which product phases are visible and reachable.
    | 1 = Core tutoring portal (accounts, courses, scheduling, Meet, alerts)
    | 2 = Public website + CMS
    | 3 = Growth features (teacher signup, resources, assignments, progress, tickets)
    |
    | Raise this when you are ready to demo or ship the next phase.
    |
    */
    'feature_phase' => max(1, (int) env('NMF_FEATURE_PHASE', 1)),

    /*
    |--------------------------------------------------------------------------
    | Minimum class duration (minutes)
    |--------------------------------------------------------------------------
    |
    | Scheduled classes must run at least this long between starts_at and ends_at.
    |
    */
    'min_class_duration_minutes' => max(1, (int) env('NMF_MIN_CLASS_DURATION_MINUTES', 30)),

    /*
    |--------------------------------------------------------------------------
    | Maximum class duration (minutes)
    |--------------------------------------------------------------------------
    |
    | Caps same-day and overnight weekly timetable windows so swapped clocks
    | (e.g. 18:00 → 17:00) cannot save as a near-full-day class.
    |
    */
    'max_class_duration_minutes' => max(1, (int) env('NMF_MAX_CLASS_DURATION_MINUTES', 180)),

    /*
    |--------------------------------------------------------------------------
    | Course weekly schedule horizon (weeks)
    |--------------------------------------------------------------------------
    |
    | How far ahead the materializer keeps recurring class_sessions rows filled.
    |
    */
    'course_schedule_horizon_weeks' => max(1, (int) env('NMF_COURSE_SCHEDULE_HORIZON_WEEKS', 12)),

    /*
    |--------------------------------------------------------------------------
    | Public marketing site
    |--------------------------------------------------------------------------
    |
    | When false (or when feature_phase < 2), visitors hitting "/", /tutors,
    | /blog, /pages/*, etc. are redirected to the portal login.
    |
    */
    'public_site_enabled' => (bool) env('PUBLIC_SITE_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Local test mode
    |--------------------------------------------------------------------------
    |
    | Enables demo login shortcuts and local QA helpers.
    | Always forced off when APP_ENV is production — never enable on live.
    |
    */
    'test_mode' => filter_var(env('NMF_TEST_MODE', false), FILTER_VALIDATE_BOOLEAN)
        && ! in_array(env('APP_ENV', 'production'), ['production', 'prod'], true),

    /*
    |--------------------------------------------------------------------------
    | Rejected application retention (hours)
    |--------------------------------------------------------------------------
    |
    | Rejected student/teacher application accounts are hard-deleted once this
    | many hours have passed since registration_reviewed_at.
    |
    */
    'rejected_application_retention_hours' => max(
        1,
        (int) env('REJECTED_APPLICATION_RETENTION_HOURS', 72),
    ),

    /*
    |--------------------------------------------------------------------------
    | Portal AI Assistant
    |--------------------------------------------------------------------------
    |
    | Floating help bubble for guests, students, and teachers. Requires a
    | GEMINI_API_KEY for live answers; without it the assistant still loads
    | but returns the support fallback message.
    |
    */
    'assistant_enabled' => filter_var(env('ASSISTANT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Post-class attendance prompt
    |--------------------------------------------------------------------------
    |
    | When true, teachers see a modal after a class ends to confirm student
    | attendance. Meet join tracking and auto-absent still run either way.
    | Default off — re-enable with ATTENDANCE_PROMPT_ENABLED=true.
    |
    */
    'attendance_prompt_enabled' => filter_var(
        env('ATTENDANCE_PROMPT_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN,
    ),

    /*
    |--------------------------------------------------------------------------
    | Developer portal allowlist
    |--------------------------------------------------------------------------
    |
    | Comma-separated login emails for hidden developer accounts (role=developer).
    | Must match an active user with role developer. Teachers/admins are not enough.
    | Not a substitute for keeping secrets in .env.
    |
    */
    'developer_portal_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => strtolower(trim($email)),
        explode(',', (string) env('DEV_PORTAL_EMAILS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Upload size limits (kilobytes)
    |--------------------------------------------------------------------------
    |
    | Keep UI hints in sync via App\Support\UploadLimits / shared Inertia props.
    | Document/user files default to 10 MB. Branding assets stay smaller; CMS
    | marketing images may be larger.
    |
    */
    'uploads' => [
        'document_max_kb' => 10240,
        'image_max_kb' => 5120,
        'logo_max_kb' => 2048,
        'favicon_max_kb' => 512,
        'cms_image_max_kb' => 8192,
    ],
];
