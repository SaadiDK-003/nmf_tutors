import { useState } from 'react';
import TeamMemberDialog from '../../TeamMemberDialog';
import EditableImage from '../EditableImage';
import EditableText from '../EditableText';

function plainText(node) {
    return typeof node?.text === 'string' ? node.text : '';
}

const profileCtaClass =
    'inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-3 text-sm font-semibold text-white shadow-[0_14px_30px_-14px_rgba(2,132,199,0.9)] transition hover:bg-sky-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500/50 focus-visible:ring-offset-2 active:scale-[0.99]';

export function FounderCard({
    editMode,
    founder,
    index,
    updateField,
    imageUploadUrl,
    onOpen,
    canMoveLeft = false,
    canMoveRight = false,
    onMove,
}) {
    return (
        <article className="group relative flex h-full flex-col overflow-hidden rounded-[1.75rem] border border-slate-200/80 bg-white transition duration-300 hover:-translate-y-0.5 hover:border-sky-300">
            {editMode && onMove ? (
                <div className="absolute left-3 top-3 z-20 flex gap-1.5">
                    <button
                        type="button"
                        disabled={!canMoveLeft}
                        onClick={() => onMove('left')}
                        className="rounded-lg border border-slate-200 bg-white/95 px-2 py-1 text-xs font-semibold text-slate-700 shadow-sm backdrop-blur-sm enabled:hover:bg-slate-50 disabled:opacity-40"
                        aria-label="Move founder left"
                        title="Move left"
                    >
                        ←
                    </button>
                    <button
                        type="button"
                        disabled={!canMoveRight}
                        onClick={() => onMove('right')}
                        className="rounded-lg border border-slate-200 bg-white/95 px-2 py-1 text-xs font-semibold text-slate-700 shadow-sm backdrop-blur-sm enabled:hover:bg-slate-50 disabled:opacity-40"
                        aria-label="Move founder right"
                        title="Move right"
                    >
                        →
                    </button>
                </div>
            ) : null}

            <div className="relative aspect-[4/5] w-full overflow-hidden bg-slate-200 sm:aspect-[5/6]">
                <EditableImage
                    editing={editMode}
                    value={founder.photo}
                    slot={`founders.${index}.photo`}
                    uploadUrl={imageUploadUrl}
                    fill
                    onChange={(value) => updateField(`founders.${index}.photo`, value)}
                    className="absolute inset-0 h-full w-full"
                    imgClassName="object-cover object-[center_18%]"
                />
            </div>

            <div className="flex min-w-0 flex-1 flex-col p-5 sm:p-6">
                <EditableText
                    as="h3"
                    label={`Founder ${index + 1} name`}
                    editing={editMode}
                    value={founder.name}
                    onChange={(value) => updateField(`founders.${index}.name`, value)}
                    className="font-display text-xl font-semibold tracking-tight lg:text-2xl"
                />
                <EditableText
                    as="p"
                    label={`Founder ${index + 1} role`}
                    editing={editMode}
                    value={founder.role}
                    onChange={(value) => updateField(`founders.${index}.role`, value)}
                    className="mt-1 text-sm font-semibold text-sky-700"
                />

                {editMode ? (
                    <div className="mt-4 space-y-3">
                        <EditableText
                            as="p"
                            label={`Founder ${index + 1} qualifications`}
                            editing={editMode}
                            value={founder.qualifications}
                            onChange={(value) => updateField(`founders.${index}.qualifications`, value)}
                            className="text-sm leading-relaxed"
                        />
                        <EditableText
                            as="p"
                            label={`Founder ${index + 1} experience`}
                            editing={editMode}
                            value={founder.experience}
                            onChange={(value) => updateField(`founders.${index}.experience`, value)}
                            className="text-sm leading-relaxed"
                        />
                        <EditableText
                            as="p"
                            label={`Founder ${index + 1} intro`}
                            editing={editMode}
                            value={founder.intro}
                            onChange={(value) => updateField(`founders.${index}.intro`, value)}
                            className="text-sm leading-relaxed"
                        />
                    </div>
                ) : (
                    <>
                        <p className="mt-4 line-clamp-4 text-sm leading-relaxed text-slate-600 sm:line-clamp-3">
                            {plainText(founder.intro) || plainText(founder.qualifications)}
                        </p>
                        <div className="mt-auto border-t border-slate-100 pt-5">
                            <button type="button" onClick={onOpen} className={profileCtaClass}>
                                Read more
                                <span aria-hidden className="text-base leading-none">
                                    →
                                </span>
                            </button>
                        </div>
                    </>
                )}
            </div>
        </article>
    );
}

export function TeacherCard({ editMode, teacher, index, updateField, imageUploadUrl, onOpen }) {
    return (
        <article className="group flex h-full flex-col overflow-hidden rounded-[1.5rem] border border-slate-200/80 bg-white shadow-[0_18px_50px_-40px_rgba(15,23,42,0.4)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_24px_60px_-34px_rgba(2,132,199,0.35)]">
            <div className="relative aspect-[4/5] w-full overflow-hidden bg-slate-200 sm:aspect-[5/6]">
                <EditableImage
                    editing={editMode}
                    value={teacher.photo}
                    slot={`teachers.${index}.photo`}
                    uploadUrl={imageUploadUrl}
                    fill
                    onChange={(value) => updateField(`teachers.${index}.photo`, value)}
                    className="absolute inset-0 h-full w-full"
                    imgClassName="object-cover object-[center_15%]"
                />
            </div>

            <div className="flex flex-1 flex-col px-4 py-4 sm:px-5 sm:pb-5 sm:pt-4">
                <EditableText
                    as="h3"
                    label={`Teacher ${index + 1} name`}
                    editing={editMode}
                    value={teacher.name}
                    onChange={(value) => updateField(`teachers.${index}.name`, value)}
                    className="font-display text-lg font-semibold tracking-tight sm:text-xl"
                />
                <EditableText
                    as="p"
                    label={`Teacher ${index + 1} subjects`}
                    editing={editMode}
                    value={teacher.subjects}
                    onChange={(value) => updateField(`teachers.${index}.subjects`, value)}
                    className="mt-1 text-sm font-semibold text-sky-700"
                />

                {editMode ? (
                    <div className="mt-3 space-y-2">
                        <EditableText
                            as="p"
                            label={`Teacher ${index + 1} qualifications`}
                            editing={editMode}
                            value={teacher.qualifications}
                            onChange={(value) => updateField(`teachers.${index}.qualifications`, value)}
                            className="text-sm leading-relaxed"
                        />
                        <EditableText
                            as="p"
                            label={`Teacher ${index + 1} experience`}
                            editing={editMode}
                            value={teacher.experience}
                            onChange={(value) => updateField(`teachers.${index}.experience`, value)}
                            className="text-sm leading-relaxed"
                        />
                    </div>
                ) : (
                    <>
                        <p className="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-600">
                            {plainText(teacher.experience) || plainText(teacher.qualifications)}
                        </p>
                        <div className="mt-auto border-t border-slate-100 pt-4">
                            <button type="button" onClick={onOpen} className={profileCtaClass}>
                                Read more
                                <span aria-hidden className="text-base leading-none">
                                    →
                                </span>
                            </button>
                        </div>
                    </>
                )}
            </div>
        </article>
    );
}

export function useTeamProfileDialog() {
    const [profile, setProfile] = useState(null);

    const dialog = (
        <TeamMemberDialog
            open={Boolean(profile)}
            onClose={() => setProfile(null)}
            name={profile?.name || ''}
            sections={profile?.sections || []}
        />
    );

    const openFounder = (founder) => {
        setProfile({
            name: plainText(founder.name),
            sections: [
                { label: 'About', body: plainText(founder.intro) },
                { label: 'Qualifications', body: plainText(founder.qualifications) },
                { label: 'Experience', body: plainText(founder.experience) },
            ],
        });
    };

    const openTeacher = (teacher) => {
        setProfile({
            name: plainText(teacher.name),
            sections: [
                { label: 'Focus', body: plainText(teacher.experience) },
                { label: 'Qualifications', body: plainText(teacher.qualifications) },
            ],
        });
    };

    return { dialog, openFounder, openTeacher };
}
