import PublicLayout from '../../Layouts/PublicLayout';

const SECTIONS = [
    {
        title: 'Mandatory NMF Tutors Portal & Login Credentials',
        points: [
            'Each student will be provided with a separate Student ID and password to access the NMF Tutors portal.',
            'NMF Tutors will allocate each teacher a specific Teacher ID and password. Teachers must use only the credentials officially allocated to them for all Academy teaching activities.',
            "Teachers must not create or use alternative accounts, use another teacher's account, or share their login credentials with anyone.",
            "All assigned lessons must be conducted directly through the official NMF Tutors portal using the teacher's allocated account. The portal is the authorised online classroom for Academy classes.",
            'Teachers must not move or conduct an assigned class through Zoom, Google Meet, WhatsApp, or any other external platform unless NMF Tutors has given prior written approval.',
            "Teachers must follow all portal procedures and instructions issued by the Academy. Use of the allocated account is compulsory throughout the teacher's engagement with NMF Tutors.",
        ],
    },
    {
        title: 'Student Communication & Non-Solicitation',
        points: [
            'Teachers must not privately contact students or parents to arrange, offer, or conduct tuition outside the Academy. All student/parent communication relating to Academy classes must take place through the portal or other channels expressly authorised by NMF Tutors.',
            'Teachers must not share personal phone numbers, private meeting links, personal social-media details, or other private contact channels for the purpose of moving Academy tuition outside the platform.',
            'Teachers must not independently offer additional private lessons, accept direct tuition requests, negotiate fees, or make separate financial arrangements with an Academy-assigned student or parent.',
            'Any request from a student or parent to arrange private tuition or move lessons outside the portal must be reported to the Academy promptly.',
            'Students introduced or assigned by NMF Tutors remain Academy-managed students. A teacher must not privately teach or solicit such a student without prior written permission from the Academy.',
        ],
    },
    {
        title: 'Timetable, Calendar & Attendance',
        points: [
            "Teachers must follow the confirmed timetable and the class calendar displayed or communicated through the NMF Tutors portal. The Academy's portal schedule is the official schedule for assigned classes.",
            'Teachers must attend classes regularly and join on time. They should be prepared to begin the lesson at the scheduled time.',
            'If unable to conduct a scheduled class, the teacher must inform the Academy at least 24 hours in advance wherever reasonably possible.',
            'In a genuine emergency, the teacher must notify the Academy as soon as possible and explain the situation. Teachers must not independently cancel or reschedule a class with a student or parent.',
            "Repeated unexplained absences, lateness, or avoidable cancellations may lead to review of the teacher's assignments or further action by the Academy.",
        ],
    },
    {
        title: 'Online Teaching Standards & Responsibilities',
        points: [
            'Teachers must prepare for each lesson, follow the assigned syllabus and learning objectives, and use suitable, lawful teaching materials.',
            'Teachers must maintain a stable internet connection and suitable device, audio equipment, and a professional teaching environment. A camera should be used where required by the Academy or class arrangements.',
            'Lessons should be interactive, engaging, age-appropriate, and focused on student learning. Teachers should check understanding and provide explanations, practice, and feedback.',
            'Teachers should keep the Academy informed about student progress, attendance, completed lessons, learning concerns, and any technical issues affecting delivery.',
            'Teachers must use respectful language and maintain professional boundaries at all times. Harassment, discrimination, abusive language, dishonesty, or inappropriate conduct is prohibited.',
        ],
    },
    {
        title: 'Fees & Monthly Teacher Payments',
        points: [
            'All tuition fees must be paid by students or parents to NMF Tutors. Teachers must not quote, negotiate, invoice, or collect tuition fees directly.',
            'NMF Tutors is responsible for paying teachers according to the compensation rate and payment arrangement agreed separately in writing.',
            'The Academy will process teacher payments by the end of each calendar month. Payment will be based on verified classes completed and the agreed compensation terms.',
            'Payment questions or discrepancies must be raised with the Academy administration.',
        ],
    },
    {
        title: 'Confidentiality, Security & Academy Resources',
        points: [
            'Teachers must keep student and parent contact details, personal information, academic records, lesson details, and Academy information confidential.',
            'Teachers must not share, copy, publish, or misuse student data, portal credentials, Academy resources, logo, accounts, or meeting links.',
            'Teachers must not record, distribute, or publish lessons or student information without appropriate authorisation.',
            'Teachers must respect copyright and use appropriate educational resources. Any safeguarding concern, complaint, or serious issue must be reported promptly to the Academy.',
        ],
    },
    {
        title: 'Breach, Academy Authority & Termination',
        points: [
            'NMF Tutors may monitor class attendance, lesson completion, and platform activity for operational, quality-assurance, and student-protection purposes.',
            'The Academy may assign or reassign students, adjust schedules, and issue reasonable operational instructions. Teachers are required to comply with Academy policies and procedures.',
            "If a teacher is found privately teaching, soliciting, or arranging off-platform tuition with an NMF Tutors student, or deliberately bypassing the Academy's portal, NMF Tutors may terminate the agreement immediately without prior notice and remove the teacher from all Academy assignments.",
            'Other serious breaches, misconduct, misuse of student information, or repeated failure to follow Academy procedures may also result in suspension or termination.',
            'Any final payment due will be assessed against verified lessons completed and the compensation terms agreed in writing.',
        ],
    },
];

const DIRECTORS = [
    { name: 'NIDA BUTT', role: 'Co-founder & Director' },
    { name: 'MOHSIN ZAKI', role: 'Co-founder & Director' },
    { name: 'MUHAMMAD FAIZAN', role: 'Co-founder & Director' },
];

export default function TeacherAgreement({ pdfUrl }) {
    return (
        <PublicLayout
            title="NMF Tutors Teacher Agreement"
            description="Online Tuition Tutor — Platform Rules, Responsibilities & Acceptance for NMF Tutors."
        >
            <div className="mx-auto max-w-5xl px-4 py-14 sm:px-6">
                <p className="text-sm font-semibold uppercase tracking-[0.18em] text-sky-700">
                    Where Learning Meets Success!
                </p>
                <h1 className="mt-3 font-display text-4xl font-semibold tracking-tight text-slate-900">
                    NMF Tutors Teacher Agreement
                </h1>
                <p className="mt-3 text-lg text-slate-600">
                    Online Tuition Tutor — Platform Rules, Responsibilities &amp; Acceptance
                </p>

                <div className="mt-6 flex flex-wrap gap-3">
                    <a
                        href={pdfUrl}
                        download
                        className="inline-flex items-center justify-center rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-700"
                    >
                        Download Teacher Agreement (PDF)
                    </a>
                </div>

                <section className="mt-10 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-5">
                    <h2 className="text-sm font-semibold uppercase tracking-wide text-rose-900">
                        Platform &amp; Non-Solicitation Rule
                    </h2>
                    <p className="mt-3 text-sm leading-relaxed text-rose-950">
                        Students assigned or introduced by NMF Tutors must remain within the Academy&apos;s managed
                        platform. A teacher must not privately engage, accept payment from, or teach an Academy student
                        outside NMF Tutors without prior written authorisation. A proven breach may result in immediate
                        termination without prior notice and removal from Academy assignments.
                    </p>
                </section>

                <section className="mt-10">
                    <h2 className="font-display text-2xl font-semibold text-slate-900">
                        Rules &amp; Responsibilities
                    </h2>
                    <ol className="mt-6 space-y-5">
                        {SECTIONS.map((section, index) => (
                            <li key={section.title} className="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                                <div className="flex gap-3">
                                    <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sm font-semibold text-sky-800">
                                        {index + 1}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <h3 className="font-semibold text-slate-900">{section.title}</h3>
                                        <ul className="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-slate-600">
                                            {section.points.map((point) => (
                                                <li key={point}>{point}</li>
                                            ))}
                                        </ul>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>

                <section className="mt-10 rounded-2xl border border-slate-200 bg-white px-5 py-5">
                    <h2 className="font-display text-2xl font-semibold text-slate-900">Agreement &amp; Acceptance</h2>
                    <p className="mt-4 text-sm leading-relaxed text-slate-700">
                        I confirm that I have read, understood, and agree to comply with the rules and responsibilities
                        stated in this Teacher Agreement and all applicable NMF Tutors portal procedures. I understand
                        that use of my allocated Teacher ID and password, conducting assigned classes through the
                        official portal, following the Academy timetable, and protecting Academy-assigned students are
                        mandatory conditions of my engagement.
                    </p>
                </section>

                <section className="mt-10 flex justify-between gap-6 border-t border-slate-200 pt-8 sm:grid-cols-3">
                    {DIRECTORS.map((director, index) => (
                        <div key={index} className={index === 1 ? 'text-center': index === 2 ? 'text-right' : 'text-left'}>
                            <div className="font-semibold text-slate-900">{director.name}</div>
                            <div className="text-sm text-slate-500">{director.role}</div>
                        </div>
                    ))}
                </section>

                <p className="mt-8 text-center text-sm font-medium text-sky-700">Where Learning Meets Success!</p>
                <p className="mt-2 text-center text-xs text-slate-500">
                    Teacher Agreement · Please retain a copy for your records · NMF Tutors
                </p>
            </div>
        </PublicLayout>
    );
}
