export function EnrolledStudentsPreview({ students = [] }) {
    if (!students.length) {
        return <p className="text-xs text-slate-500">No students enrolled on this course yet.</p>;
    }

    return (
        <div className="space-y-2">
            <p className="text-xs font-medium text-slate-600">
                Enrolled students ({students.length})
            </p>
            <div className="flex flex-wrap gap-2">
                {students.map((student) => (
                    <span
                        key={student.id}
                        className="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-800"
                        title={student.email || undefined}
                    >
                        {student.name}
                    </span>
                ))}
            </div>
        </div>
    );
}
