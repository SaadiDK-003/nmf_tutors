<?php

namespace Database\Seeders;

use App\Enums\AssistantAudience;
use App\Models\AssistantArticle;
use Illuminate\Database\Seeder;

class AssistantArticleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->articles() as $index => $article) {
            AssistantArticle::query()->updateOrCreate(
                ['slug' => $article['slug']],
                [
                    ...$article,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @return list<array{title: string, slug: string, category: string, audience: string, body: string}>
     */
    protected function articles(): array
    {
        return [
            [
                'title' => 'Accessing your dashboard',
                'slug' => 'accessing-your-dashboard',
                'category' => 'getting-started',
                'audience' => AssistantAudience::All->value,
                'body' => <<<'TXT'
After you sign in at the Login page, you land on Dashboard.

Use the left sidebar to move around the portal. Menu labels are exact: do not invent other page names.

Student sidebar: Dashboard; Learning (Timetable, Assignments, Progress, Resources); Alerts.
Teacher sidebar: Dashboard; Teaching (Timetable, Availability, Assignments, Progress, Resources, Library); Support; Alerts.
Admin sidebar covers people, courses, scheduling, branding settings, and system tools.

If you cannot sign in, use Forgot password on the login page, or contact support from the public Contact page.
TXT,
            ],
            [
                'title' => 'Student registration',
                'slug' => 'student-registration',
                'category' => 'registration',
                'audience' => AssistantAudience::Guest->value,
                'body' => <<<'TXT'
Guests can apply as a student from Student registration (/register/student) when growth features are enabled.

Complete the registration form with your details and submit the application.
An admin reviews student applications. When approved, you receive account access details by email and can sign in to the student portal.
TXT,
            ],
            [
                'title' => 'Teacher registration',
                'slug' => 'teacher-registration',
                'category' => 'registration',
                'audience' => AssistantAudience::Guest->value,
                'body' => <<<'TXT'
Guests can apply as a teacher from Teacher registration (/register/teacher) when growth features are enabled.

Submit the teacher application form, including profile details and agreements where required.
Admins review teacher applications. After approval, you receive login details and can open the teacher portal Dashboard, Teaching → Timetable, and Teaching → Availability.
TXT,
            ],
            [
                'title' => 'Finding teachers on the website',
                'slug' => 'finding-teachers',
                'category' => 'public-site',
                'audience' => AssistantAudience::Guest->value,
                'body' => <<<'TXT'
On the public website, open Teachers from the navigation to browse home teachers showcased by the school.

For enrollment or demo requests, use Contact or the registration flows. Public tutor discovery listing may redirect to home depending on current portal configuration.
TXT,
            ],
            [
                'title' => 'Booking a demo or contacting support',
                'slug' => 'booking-demo-or-contact',
                'category' => 'public-site',
                'audience' => AssistantAudience::Guest->value,
                'body' => <<<'TXT'
Use the public Contact page to send a message to the school.

If the WhatsApp widget is enabled in platform settings, a floating WhatsApp button appears on public pages so you can chat using the configured school number.
Do not invent phone numbers; only use the WhatsApp button or contact details shown on the site.
TXT,
            ],
            [
                'title' => 'Student timetable',
                'slug' => 'student-schedule',
                'category' => 'classes',
                'audience' => AssistantAudience::Student->value,
                'body' => <<<'TXT'
Signed-in students open Learning → Timetable in the left sidebar (page title: Class timetable).

There is no sidebar item named Schedule. The route is /student/schedule, but the menu label is Timetable.

On Timetable you see enrolled lessons in a calendar. Open a day, then open a class to see instructor, status, and Join Meet when allowed.
From Dashboard you can also click Open timetable calendar.
TXT,
            ],
            [
                'title' => 'Joining a live Google Meet class',
                'slug' => 'joining-live-class',
                'category' => 'classes',
                'audience' => AssistantAudience::Student->value,
                'body' => <<<'TXT'
Students join live classes with the portal Join Meet button. Always use that button — do not paste Meet links from elsewhere. Never tell students to open a page named Schedule.

How to join:
1. From Dashboard, check the Live classes panel. When a class is live or the join window is open, use Join Meet there.
2. Or open Learning → Timetable, select the class day, expand the class, then click Join Meet.

Join Meet is available from a few minutes before class start (admin setting, 1–10 minutes early) until the class end time.
If Join Meet is disabled or missing, the class is outside the join window, not ready yet, or marked missed.
Meet rooms rotate after each class ends, so always join from the portal for the current link.
TXT,
            ],
            [
                'title' => 'Requesting a makeup class',
                'slug' => 'requesting-makeup-class',
                'category' => 'classes',
                'audience' => AssistantAudience::Student->value,
                'body' => <<<'TXT'
To request a makeup after a missed class:
1. Open Learning → Timetable.
2. Find the missed class (shown with a Missed class badge).
3. Expand that class and click Request makeup.

If you already requested makeup, the page shows that the request was sent and an admin will schedule a new class time.
Alerts still notify you about important class updates.
TXT,
            ],
            [
                'title' => 'Student assignments',
                'slug' => 'student-assignments',
                'category' => 'assignments',
                'audience' => AssistantAudience::Student->value,
                'body' => <<<'TXT'
Students open Learning → Assignments in the sidebar (when growth features are enabled) to view published coursework.

Open an assignment to read instructions, submit work, and review teacher feedback when it is returned.
TXT,
            ],
            [
                'title' => 'Student progress and resources',
                'slug' => 'student-progress-resources',
                'category' => 'learning',
                'audience' => AssistantAudience::Student->value,
                'body' => <<<'TXT'
Students can open Learning → Progress to review class notes and attendance when that feature is enabled. Attendance usually comes from Join Meet clicks.

Open Learning → Resources to view or download learning materials shared by the school.
TXT,
            ],
            [
                'title' => 'Student profile and account settings',
                'slug' => 'student-profile',
                'category' => 'account',
                'audience' => AssistantAudience::Student->value,
                'body' => <<<'TXT'
Use the account / profile controls in the portal header or sidebar footer available to your role to review your account details.

For password changes after a temporary password, the portal may require Force change password on first login.
TXT,
            ],
            [
                'title' => 'Teacher timetable and sessions',
                'slug' => 'teacher-timetable',
                'category' => 'classes',
                'audience' => AssistantAudience::Teacher->value,
                'body' => <<<'TXT'
Teachers open Teaching → Timetable in the sidebar to see scheduled class sessions.

From Timetable, open a session to review class details and use Join Meet when the session join window is open.
Always join with the portal Join Meet button so attendance is recorded. Meet links rotate after each class ends.
TXT,
            ],
            [
                'title' => 'Managing teacher availability',
                'slug' => 'teacher-availability',
                'category' => 'teaching',
                'audience' => AssistantAudience::Teacher->value,
                'body' => <<<'TXT'
Teachers open Teaching → Availability to set or update weekly availability used by the school for scheduling.

Save your availability after making changes so admins can plan classes around your open slots.
TXT,
            ],
            [
                'title' => 'Teacher attendance after class',
                'slug' => 'teacher-attendance',
                'category' => 'teaching',
                'audience' => AssistantAudience::Teacher->value,
                'body' => <<<'TXT'
Attendance is tracked from portal Join Meet clicks. Teachers and students should always join with the portal Join Meet button.

When a class ends, anyone who never joined from the portal is marked missed automatically. No attendance popup is required.

To correct a mark or add lesson notes, open Teaching → Progress, then open that class session.
TXT,
            ],
            [
                'title' => 'Teacher support tickets',
                'slug' => 'teacher-support-tickets',
                'category' => 'support',
                'audience' => AssistantAudience::Teacher->value,
                'body' => <<<'TXT'
Teachers open Support in the sidebar to create and follow support tickets with admins.

Reply inside an existing ticket to continue the conversation. Alerts notify you when admins respond.
TXT,
            ],
            [
                'title' => 'Teacher assignments workflow',
                'slug' => 'teacher-assignments',
                'category' => 'assignments',
                'audience' => AssistantAudience::Teacher->value,
                'body' => <<<'TXT'
Teachers open Teaching → Assignments to publish coursework and review student submissions when growth features are enabled.

After students submit work, open the assignment to leave feedback. Related emails can be turned on or off by admins in Email Notifications, but portal assignment pages still work either way.
TXT,
            ],
            [
                'title' => 'Downloading resources and documents',
                'slug' => 'downloading-resources',
                'category' => 'resources',
                'audience' => AssistantAudience::All->value,
                'body' => <<<'TXT'
Students open Learning → Resources. Teachers open Teaching → Resources or Teaching → Library when those menu items are enabled.

Open a resource to view or download materials shared by the school. Private uploads are protected and only available to authorized portal users.
TXT,
            ],
        ];
    }
}
