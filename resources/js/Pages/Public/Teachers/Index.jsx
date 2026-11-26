import { Link } from '@inertiajs/react';
import { TeacherCard, useTeamProfileDialog } from '../../../Components/CmsEditor/layouts/TeamProfiles';
import PublicLayout from '../../../Layouts/PublicLayout';

export default function Index({ teachers = [] }) {
    const { dialog, openTeacher } = useTeamProfileDialog();

    return (
        <PublicLayout
            title="Our teachers"
            description="Meet the NMF Tutors teaching team — profiles, subjects, and experience."
        >
            <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <Link href="/" className="text-sm font-semibold text-sky-700 hover:text-sky-800">
                    ← Back to home
                </Link>
                <h1 className="mt-4 font-display text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl">
                    Our teachers
                </h1>
                <p className="mt-3 max-w-2xl text-slate-500">
                    Browse the full teaching team. Open a profile to read more about their focus and qualifications.
                </p>

                {teachers.length === 0 ? (
                    <div className="mt-10 rounded-2xl border border-dashed border-slate-200 bg-white px-4 py-12 text-center text-sm text-slate-500">
                        No teacher profiles are published yet.
                    </div>
                ) : (
                    <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {teachers.map((teacher, index) => (
                            <TeacherCard
                                key={teacher.id ?? index}
                                editMode={false}
                                teacher={teacher}
                                index={index}
                                updateField={() => {}}
                                imageUploadUrl=""
                                onOpen={() => openTeacher(teacher)}
                            />
                        ))}
                    </div>
                )}
            </div>
            {dialog}
        </PublicLayout>
    );
}
