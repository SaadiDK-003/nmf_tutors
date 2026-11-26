<?php

namespace App\Support;

class CmsFrontPageDefaults
{
    /**
     * @return list<string>
     */
    public static function editableSlugs(): array
    {
        return [
            'home',
            'about',
            'curriculum',
            'how-it-works',
            'policies',
            'privacy',
            'terms',
        ];
    }

    public static function supports(string $slug): bool
    {
        return in_array($slug, self::editableSlugs(), true);
    }

    public static function layoutFor(string $slug): string
    {
        return match ($slug) {
            'home' => 'home',
            'about' => 'about',
            'curriculum' => 'curriculum',
            'how-it-works' => 'steps',
            'policies' => 'policies',
            'privacy' => 'privacy',
            'terms' => 'terms',
            default => 'about',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function blocks(string $slug): array
    {
        return match ($slug) {
            'home' => self::home(),
            'about' => self::about(),
            'curriculum' => self::curriculum(),
            'how-it-works' => self::howItWorks(),
            'policies' => self::policies(),
            'privacy' => self::privacy(),
            'terms' => self::terms(),
            default => self::about(),
        };
    }

    /**
     * @param  array<string, mixed>|null  $stored
     * @return array<string, mixed>
     */
    public static function merge(string $slug, ?array $stored): array
    {
        $defaults = self::blocks($slug);

        // If layout changed (redesign), use fresh defaults so pages don't keep the old About shape.
        if ($stored === null || $stored === [] || ($stored['layout'] ?? null) !== $defaults['layout']) {
            return $defaults;
        }

        // Drop nulls so partial/corrupt JSON cannot wipe list or text nodes (e.g. subjects => null).
        $merged = array_replace_recursive($defaults, self::stripNulls($stored));

        // Keep custom builder sections as stored (do not index-merge recursively).
        $merged['customSections'] = is_array($stored['customSections'] ?? null)
            ? array_values($stored['customSections'])
            : [];

        // Keep curated list sections as stored so cards are not index-mangled by recursive merge.
        $listKeys = match ($slug) {
            'home' => ['programmes', 'whyChoose', 'founders', 'teachers'],
            'about' => ['pillars'],
            'curriculum' => ['subjects', 'levels'],
            'how-it-works' => ['steps'],
            'policies' => ['sections'],
            'privacy' => ['practices'],
            'terms' => ['clauses'],
            default => [],
        };

        $storedVersion = (int) ($stored['version'] ?? 0);
        $defaultVersion = (int) ($defaults['version'] ?? 0);
        $refreshHomeTeam = $slug === 'home' && $storedVersion < $defaultVersion;

        foreach ($listKeys as $listKey) {
            // Teachers are managed in Admin → CMS → Teachers (home_teachers table), not content_blocks.
            if ($refreshHomeTeam && in_array($listKey, ['founders', 'whyChoose'], true)) {
                $merged[$listKey] = $defaults[$listKey] ?? [];

                continue;
            }

            if (is_array($stored[$listKey] ?? null) && $stored[$listKey] !== []) {
                $merged[$listKey] = array_values(self::stripNulls($stored[$listKey]));
            } elseif (! is_array($merged[$listKey] ?? null)) {
                $merged[$listKey] = $defaults[$listKey];
            }
        }

        if ($refreshHomeTeam) {
            // Bump version and refresh curated lists + hero CTA/banner — keep other editor text/style customizations.
            $merged['version'] = $defaultVersion;
            $merged['heroBackground'] = $defaults['heroBackground'];
            $merged['heroBackgroundMobile'] = $defaults['heroBackgroundMobile'];
            $merged['heroSecondaryCta'] = $defaults['heroSecondaryCta'];
        }

        return self::ensureStructure($defaults, $merged);
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<string, mixed>
     */
    protected static function stripNulls(array $value): array
    {
        $clean = [];

        foreach ($value as $key => $child) {
            if ($child === null) {
                continue;
            }

            $clean[$key] = is_array($child) ? self::stripNulls($child) : $child;
        }

        return $clean;
    }

    /**
     * Fill any missing/null keys from defaults after merge so layouts never see null.map.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $merged
     * @return array<string, mixed>
     */
    protected static function ensureStructure(array $defaults, array $merged): array
    {
        foreach ($defaults as $key => $defaultValue) {
            if (! array_key_exists($key, $merged) || $merged[$key] === null) {
                $merged[$key] = $defaultValue;

                continue;
            }

            if (is_array($defaultValue) && is_array($merged[$key])) {
                $isTextNode = array_key_exists('text', $defaultValue) && array_key_exists('style', $defaultValue);
                $isImageNode = array_key_exists('src', $defaultValue) && array_key_exists('alt', $defaultValue);

                if ($isTextNode || $isImageNode) {
                    $merged[$key] = array_replace_recursive($defaultValue, self::stripNulls($merged[$key]));

                    continue;
                }

                if (array_is_list($defaultValue) && array_is_list($merged[$key])) {
                    foreach ($defaultValue as $index => $defaultItem) {
                        if (! array_key_exists($index, $merged[$key]) || $merged[$key][$index] === null) {
                            $merged[$key][$index] = $defaultItem;

                            continue;
                        }

                        if (is_array($defaultItem) && is_array($merged[$key][$index])) {
                            $merged[$key][$index] = self::ensureStructure($defaultItem, $merged[$key][$index]);
                        }
                    }
                }
            }
        }

        return $merged;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function home(): array
    {
        return [
            'layout' => 'home',
            'version' => 18,
            'heroTitle' => self::text('NMF Tutors', '3.5rem', 'Fraunces', '#ffffff'),
            'heroLead' => self::text(
                'Live tutoring for O Levels, IGCSE, A Levels, and IBDP — clear schedules, qualified tutors, personalised learning.',
                '1.25rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'heroIntro' => self::text(
                'NMF Tutors helps students prepare with focused live classes, dependable timetables, and teachers who know exam pathways inside out. Join as a student or find a tutor who fits your goals.',
                '1rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'heroPrimaryCta' => self::text('Student Registration', '1rem', 'DM Sans', '#0f172a'),
            'heroSecondaryCta' => self::text('Book a free Demo', '1rem', 'DM Sans', '#0a1628'),
            'heroBackground' => self::image(
                '/images/home/live-online-tutoring-banner.webp',
                'Live online tutoring for O Levels, IGCSE, A Levels, IBDP and more',
            ),
            'heroBackgroundMobile' => self::image(
                '/images/home/live-online-tutoring-banner-mobile.webp',
                'Live online tutoring for O Levels, IGCSE, A Levels, IBDP and more',
            ),
            'programmesHeading' => self::text('Programmes', '2.25rem', 'Fraunces', '#0f172a'),
            'programmesLead' => self::text(
                'Structured support across the pathways families ask for most.',
                '1.125rem',
                'DM Sans',
                '#64748b',
            ),
            'programmes' => [
                self::item('O Levels', 'Exam-focused tutoring that builds strong foundations across core subjects.'),
                self::item('IGCSE', 'Clear topic plans and live practice aligned to IGCSE assessment styles.'),
                self::item('A Levels', 'Deeper subject mastery with tutors who coach for confidence under pressure.'),
                self::item('IBDP', 'Balanced support for IBDP coursework, exams, and subject choices.'),
            ],
            'whyHeading' => self::text('Why Choose NMF Tutors?', '2.25rem', 'Fraunces', '#0f172a'),
            'whyLead' => self::text(
                'Experienced teachers, personalised lessons, and flexible online learning — built around every student.',
                '1.125rem',
                'DM Sans',
                '#64748b',
            ),
            'whyChoose' => [
                self::item('Experienced Educators', 'Learn from dedicated teachers with strong subject expertise.'),
                self::item('All Subjects Under One Roof', 'Academic support across a wide range of subjects and curricula.'),
                self::item('Personalised Learning', 'Lessons tailored to each student’s needs and learning pace.'),
                self::item('Quality Teaching', 'Clear explanations, interactive lessons, and concept-based learning.'),
                self::item('Exam Preparation', 'Structured revision, practice, and feedback to support academic progress.'),
                self::item('Flexible Online Learning', 'Learn from anywhere with convenient online tutoring.'),
            ],
            'missionVisionHeading' => self::text(
                'NMF Tutors – Where Learning Meets Success!',
                '2.25rem',
                'Fraunces',
                '#0f172a',
            ),
            'missionTitle' => self::text('Mission', '0.875rem', 'DM Sans', '#0369a1'),
            'missionBody' => self::text(
                'To make learning simple, clear, and effective so every student builds confidence and achieves their best.',
                '1.125rem',
                'DM Sans',
                '#475569',
            ),
            'visionTitle' => self::text('Vision', '0.875rem', 'DM Sans', '#b45309'),
            'visionBody' => self::text(
                'To become the most trusted name in tutoring by inspiring students to excel in studies and beyond.',
                '1.125rem',
                'DM Sans',
                '#475569',
            ),
            'foundersHeading' => self::text('Meet Our Founders', '2.25rem', 'Fraunces', '#0f172a'),
            'foundersLead' => self::text(
                'Education leaders building a tutoring experience families can trust.',
                '1.125rem',
                'DM Sans',
                '#64748b',
            ),
            'founders' => [
                self::founder(
                    'Nida Butt',
                    'Co-Founder & Director',
                    "MSc in Statistics – University of Karachi\nBS in Computer Science – University of Karachi",
                    'With over a decade of teaching experience, Nida has worked at Beaconhouse, The Indus Academy, Sceptre College and World Academy. She specialises in Computer Science, ICT, STEM education, Python, Visual Basic and Robotics, with additional experience in academic leadership, curriculum development and teacher mentoring.',
                    'Nida Butt is an experienced Computer Science educator and Co-Founder & Director of NMF Tutors, passionate about technology-driven education and helping students develop practical computing and problem-solving skills.',
                    'Nida Butt',
                    '/images/home/team/nida-butt.webp',
                ),
                self::founder(
                    'Mohsin Zaki',
                    'Co-Founder & Director',
                    "MPhil in Applied Mathematics — NED University of Engineering & Technology\nBachelor's degree in Industrial & Manufacturing Engineering\nBachelor of Education (B.Ed.)",
                    'With over a decade of teaching experience, Mohsin has worked at The Learning Tree, Beaconhouse, The City School, Denning Law College, and other institutions. His expertise includes Cambridge Mathematics, Pearson Edexcel, IB Mathematics, Additional Mathematics, and university-level quantitative subjects for school and higher-education students across national and international curricula.',
                    'Mohsin Zaki is a Mathematics educator and Co-Founder & Director of NMF Tutors, dedicated to delivering high-quality mathematics education through effective teaching strategies and student-centred learning.',
                    'Mohsin Zaki',
                    '/images/home/team/mohsin-zaki.webp',
                ),
                self::founder(
                    'Muhammad Faizan',
                    'Co-Founder & Director',
                    "MPhil in Applied Mathematics\nMSc in Applied Mathematics\nBSc (Hons.) in Applied Mathematics\nBachelor of Education (B.Ed.)",
                    'With 14 years of teaching experience across schools, colleges, universities, and online learning platforms, Muhammad Faizan has taught at institutions including Beaconhouse and The City School. He specialises in Cambridge O Level, A Level, IGCSE, and Pearson Edexcel Mathematics, with an emphasis on examination preparation and mathematical reasoning.',
                    'Muhammad Faizan is an experienced Mathematics educator with a strong academic background in Applied Mathematics and a commitment to helping students develop conceptual understanding and problem-solving skills.',
                    'Muhammad Faizan',
                    '/images/home/team/muhammad-faizan.webp',
                ),
            ],
            'teachersHeading' => self::text('Meet Our Teachers', '2.25rem', 'Fraunces', '#0f172a'),
            'teachersLead' => self::text(
                'Subject specialists students work with every week — open a profile to read the full background.',
                '1.125rem',
                'DM Sans',
                '#64748b',
            ),
            'teachers' => [
                self::teacher(
                    'Waleed Adnan',
                    'M.Sc. Astrophysics (Gold Medalist); B.Sc. Electronics Engineering; B.Ed. (Hons.).',
                    'Physics & Science Teacher',
                    '12 years teaching Physics and Sciences across Cambridge, Pearson Edexcel, Oxford AQA, and IB. Currently at British Overseas School, Karachi, and formerly a Science Lead Teacher with a strong record of student achievement.',
                    'Waleed Adnan',
                    '/images/home/team/waleed-adnan.webp',
                ),
                self::teacher(
                    'Naureen Najam',
                    'M.Sc. in Biotechnology, University of Karachi.',
                    'Chemistry Teacher',
                    'Over 18 years teaching Chemistry across Cambridge, AQA, Pearson Edexcel, and IGCSE. Has taught at The City School campuses in Karachi and Islamabad, with a focus on innovative methods, student development, and critical thinking.',
                    'Naureen Najam',
                    '/images/home/team/naureen-najam.webp',
                ),
                self::teacher(
                    'Ibaad Aziz',
                    'A Levels and AP Physics teacher at Trinity School, Lahore — an IB Continuum School.',
                    'A Levels & AP Physics Teacher',
                    'Supports students across the IB Diploma Programme, Cambridge A Levels, and American high school / AP courses, with a focus on conceptual understanding and problem-solving.',
                    'Ibaad Aziz',
                    '/images/home/team/ibaad-aziz.webp',
                ),
                self::teacher(
                    'Muniba Khan',
                    'Bachelor of Science in Digital Marketing, KIET University.',
                    'English Language Tutor | Digital Marketer | Content Creator',
                    'Teaches O Levels English Language and Literature at The City School and Civilizations Public School. Also works as a freelance social media manager and content writer, helping students build communication skills and confidence.',
                    'Muniba Khan',
                    '/images/home/team/muniba-khan.webp',
                ),
                self::teacher(
                    'Moaz Bin Saleem',
                    'Postgraduate qualifications in Finance and Economics; MBA in Finance.',
                    'Economics and Business Studies',
                    'Over 10 years teaching Economics and Business Studies at Beaconhouse School, The City School, and Zia-Uddin College. Experience includes curriculum development, examination paper preparation, academic coordination, and real-world case studies that strengthen analytical thinking.',
                    'Moaz Bin Saleem',
                    '/images/home/team/moaz-bin-saleem.webp',
                ),
                self::teacher(
                    'Mazhar Ahmad',
                    'MPhil in English Linguistics, University of Sindh; MA in English Literature and Linguistics, NUML.',
                    'English Language & Literature',
                    'Specialises in Pearson Edexcel International GCSE English A, IB English Language and Literature, and O Level English Language. Has taught at Discovery Centre, Beaconhouse College Programme, and The City School, with a focus on technology integration, effective communication, and continuous professional development that builds students’ language proficiency, analytical skills, and confidence.',
                    'Mazhar Ahmad',
                    '/images/home/team/mazhar-ahmad.webp',
                ),
            ],
            'testimonialsHeading' => self::text('Student Testimonials', '2.25rem', 'Fraunces', '#0f172a'),
            'testimonialsLead' => self::text(
                'Hear from students about live classes, clear teaching, and real progress.',
                '1.125rem',
                'DM Sans',
                '#64748b',
            ),
            'finalHeading' => self::text('Ready to get started?', '2.25rem', 'Fraunces', '#0f172a'),
            'finalLead' => self::text(
                'Register as a student or apply to teach. Our team reviews each application so every learner gets the right match.',
                '1.125rem',
                'DM Sans',
                '#64748b',
            ),
            'finalStudentCta' => self::text('Register as a student', '1rem', 'DM Sans', '#0f172a'),
            'finalTeacherCta' => self::text('Teach with us', '1rem', 'DM Sans', '#0f172a'),
            'customSections' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function about(): array
    {
        return [
            'layout' => 'about',
            'version' => 2,
            'heroTitle' => self::text('About NMF Tutors', '3.5rem', 'Fraunces', '#ffffff'),
            'heroLead' => self::text(
                'Live tutoring built for clear schedules, trusted teachers, and steady progress.',
                '1.25rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'heroImage' => self::image(null, 'Students and teachers learning together'),
            'storyHeading' => self::text('Built for dependable learning', '2.25rem', 'Fraunces', '#0f172a'),
            'storyBody' => self::text(
                'NMF Tutors connects students with dedicated teachers through scheduled live classes, clear timetables, and a focused learning portal. We care about dependable session planning, transparent communication, and a professional classroom experience online.',
                '1.125rem',
                'DM Sans',
                '#475569',
            ),
            'storyImage' => self::image(null, 'Live tutoring session'),
            'pillarsHeading' => self::text('What we stand for', '2.25rem', 'Fraunces', '#0f172a'),
            'pillars' => [
                self::item('Clarity', 'Schedules, Meet links, and roles stay easy to follow for families and teachers.'),
                self::item('Live classes', 'Real-time sessions keep learning personal, with reminders when class is near.'),
                self::item('Steady progress', 'A calm portal helps everyone stay aligned week after week.'),
            ],
            'customSections' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function curriculum(): array
    {
        return [
            'layout' => 'curriculum',
            'version' => 2,
            'heroTitle' => self::text('Curriculum & Subjects', '3.5rem', 'Fraunces', '#ffffff'),
            'heroLead' => self::text(
                'Structured subjects and guided pathways tailored to each learner.',
                '1.25rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'introHeading' => self::text('What we teach', '2.25rem', 'Fraunces', '#0f172a'),
            'introBody' => self::text(
                'Our curriculum supports O Levels, IGCSE, A Levels, and IBDP with clear subject pathways. Teachers and our team coordinate course assignments so every student follows a focused plan with scheduled live practice.',
                '1.125rem',
                'DM Sans',
                '#475569',
            ),
            'subjectsHeading' => self::text('Subject pathways', '2rem', 'Fraunces', '#0f172a'),
            'subjects' => [
                self::item('O Levels', 'Exam-focused tutoring that builds strong foundations across core subjects.'),
                self::item('IGCSE', 'Clear topic plans and live practice aligned to IGCSE assessment styles.'),
                self::item('A Levels', 'Deeper subject mastery with tutors who coach for confidence under pressure.'),
                self::item('IBDP', 'Balanced support for IBDP coursework, exams, and subject choices.'),
            ],
            'levelsHeading' => self::text('How learners progress', '2rem', 'Fraunces', '#0f172a'),
            'levels' => [
                self::item('Start', 'Placement and course assignment so the first weeks feel clear.'),
                self::item('Build', 'Regular live classes reinforce skills with Meet links and reminders.'),
                self::item('Advance', 'Move into deeper exam pathways as confidence and results grow.'),
            ],
            'customSections' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function howItWorks(): array
    {
        return [
            'layout' => 'steps',
            'version' => 2,
            'heroTitle' => self::text('How it works', '3.5rem', 'Fraunces', '#ffffff'),
            'heroLead' => self::text(
                'Enroll, get assigned, join live classes, and track your timetable.',
                '1.25rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'stepsHeading' => self::text('Your path into class', '2.25rem', 'Fraunces', '#0f172a'),
            'steps' => [
                self::item('1 · Enroll', 'Register online or contact us — our team helps you get started quickly.'),
                self::item('2 · Get assigned', 'We match teachers and students into the right courses.'),
                self::item('3 · Join live', 'Open your timetable and join Google Meet when class begins.'),
                self::item('4 · Stay notified', 'Receive reminders for upcoming sessions so nothing is missed.'),
            ],
            'closingHeading' => self::text('Everything in one place', '1.875rem', 'Fraunces', '#ffffff'),
            'closingBody' => self::text(
                'Schedules, Meet links, alerts, and clear dashboards stay together so families and teachers stay aligned.',
                '1.125rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'customSections' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function policies(): array
    {
        return [
            'layout' => 'policies',
            'version' => 2,
            'heroTitle' => self::text('Policies', '3.5rem', 'Fraunces', '#0f172a'),
            'heroLead' => self::text(
                'Operational policies for scheduling, attendance, and platform use.',
                '1.25rem',
                'DM Sans',
                '#64748b',
            ),
            'sectionsHeading' => self::text('Platform guidelines', '2rem', 'Fraunces', '#0f172a'),
            'sections' => [
                self::item('Scheduling', 'Class schedules are set by our team and teachers. Students should join using the provided Meet link at the scheduled time.'),
                self::item('Attendance', 'Please arrive on time. If you cannot attend, contact support or your teacher as early as possible.'),
                self::item('Account access', 'Access is role-based. Keep login credentials private and contact support for help with account changes.'),
                self::item('Conduct', 'Use NMF Tutors respectfully for learning and teaching only. Misuse may lead to account review.'),
            ],
            'customSections' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function privacy(): array
    {
        return [
            'layout' => 'privacy',
            'version' => 2,
            'heroTitle' => self::text('Privacy Policy', '3.5rem', 'Fraunces', '#ffffff'),
            'heroLead' => self::text(
                'How we handle personal information on the NMF Tutors platform.',
                '1.25rem',
                'DM Sans',
                '#cbd5e1',
            ),
            'introHeading' => self::text('Your information, used carefully', '2.25rem', 'Fraunces', '#0f172a'),
            'introBody' => self::text(
                'We collect account details needed to run tutoring services and keep classes running smoothly. Contact support anytime if you have privacy questions.',
                '1.125rem',
                'DM Sans',
                '#475569',
            ),
            'practicesHeading' => self::text('How data is handled', '2rem', 'Fraunces', '#0f172a'),
            'practices' => [
                self::item('What we collect', 'Name, email, role, schedule information, and messages sent through contact forms.'),
                self::item('How we use it', 'To operate classes, send notifications, and improve the learning experience.'),
                self::item('Who can help', 'Reach support for privacy questions or account-related data requests.'),
            ],
            'contactNote' => self::text(
                'For privacy questions, use Contact support from the website footer or email our team.',
                '1rem',
                'DM Sans',
                '#64748b',
            ),
            'customSections' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function terms(): array
    {
        return [
            'layout' => 'terms',
            'version' => 2,
            'heroTitle' => self::text('Terms & Conditions', '3.5rem', 'Fraunces', '#0f172a'),
            'heroLead' => self::text(
                'Terms governing use of the NMF Tutors portal and website.',
                '1.25rem',
                'DM Sans',
                '#64748b',
            ),
            'introBody' => self::text(
                'By using NMF Tutors you agree to use the platform for legitimate learning and teaching purposes only. Please read these terms carefully.',
                '1.125rem',
                'DM Sans',
                '#475569',
            ),
            'clausesHeading' => self::text('Terms of use', '2rem', 'Fraunces', '#0f172a'),
            'clauses' => [
                self::item('Acceptable use', 'The portal is for legitimate learning and teaching only.'),
                self::item('Accounts', 'Accounts may be deactivated for misuse or policy violations.'),
                self::item('Schedules & classes', 'Live sessions follow the timetable and Meet links provided in the portal.'),
                self::item('Changes', 'We may update class tools such as recordings and assignments; continued use means you accept the current terms.'),
            ],
            'customSections' => [],
        ];
    }

    /**
     * @return array{title: array{text: string, style: array<string, string>}, body: array{text: string, style: array<string, string>}}
     */
    protected static function item(string $title, string $body): array
    {
        return [
            'title' => self::text($title, '1.5rem', 'Fraunces', '#0f172a'),
            'body' => self::text($body, '1rem', 'DM Sans', '#64748b'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function founder(
        string $name,
        string $role,
        string $qualifications,
        string $experience,
        string $intro,
        string $photoAlt,
        ?string $photoSrc = null,
    ): array {
        return [
            'name' => self::text($name, '1.5rem', 'Fraunces', '#0f172a'),
            'role' => self::text($role, '0.875rem', 'DM Sans', '#0369a1'),
            'qualifications' => self::text($qualifications, '1rem', 'DM Sans', '#475569'),
            'experience' => self::text($experience, '1rem', 'DM Sans', '#475569'),
            'intro' => self::text($intro, '1rem', 'DM Sans', '#64748b'),
            'photo' => self::image($photoSrc, $photoAlt),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function teacher(
        string $name,
        string $qualifications,
        string $subjects,
        string $experience,
        string $photoAlt,
        ?string $photoSrc = null,
    ): array {
        return [
            'name' => self::text($name, '1.25rem', 'Fraunces', '#0f172a'),
            'qualifications' => self::text($qualifications, '1rem', 'DM Sans', '#475569'),
            'subjects' => self::text($subjects, '1rem', 'DM Sans', '#0369a1'),
            'experience' => self::text($experience, '1rem', 'DM Sans', '#64748b'),
            'photo' => self::image($photoSrc, $photoAlt),
        ];
    }

    /**
     * @return array{text: string, style: array{fontSize: string, fontFamily: string, color: string, textAlign: string}}
     */
    public static function text(string $text, string $fontSize, string $fontFamily, string $color, string $textAlign = 'left'): array
    {
        return [
            'text' => $text,
            'style' => [
                'fontSize' => $fontSize,
                'fontFamily' => $fontFamily,
                'color' => $color,
                'textAlign' => $textAlign,
            ],
        ];
    }

    /**
     * @return array{src: string|null, alt: string}
     */
    public static function image(?string $src, string $alt): array
    {
        return [
            'src' => $src,
            'alt' => $alt,
        ];
    }
}
