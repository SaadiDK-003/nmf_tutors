import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { DarkHero, ItemCard } from './shared';

export default function CurriculumLayout({ editMode, blocks, updateField, imageUploadUrl }) {
    return (
        <EditablePageSections
            editMode={editMode}
            blocks={blocks}
            updateField={updateField}
            imageUploadUrl={imageUploadUrl}
        >
            <EditablePageSections.Block name="hero">
                <DarkHero editMode={editMode} blocks={blocks} updateField={updateField} />
            </EditablePageSections.Block>

            <EditablePageSections.Block name="intro">
                <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                    <EditableText
                        as="h2"
                        label="Intro heading"
                        editing={editMode}
                        value={blocks.introHeading}
                        onChange={(value) => updateField('introHeading', value)}
                        className="font-display font-semibold tracking-tight"
                    />
                    <div className="mt-4">
                        <EditableText
                            as="p"
                            label="Intro body"
                            editing={editMode}
                            value={blocks.introBody}
                            onChange={(value) => updateField('introBody', value)}
                            className="leading-relaxed"
                        />
                    </div>
                </section>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="subjects">
                <section className="border-y border-slate-200/80 bg-white">
                    <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                        <EditableText
                            as="h2"
                            label="Subjects heading"
                            editing={editMode}
                            value={blocks.subjectsHeading}
                            onChange={(value) => updateField('subjectsHeading', value)}
                            className="font-display font-semibold tracking-tight"
                        />
                        <div className="mt-10 grid gap-5 md:grid-cols-2">
                            {(blocks.subjects || []).map((subject, index) => (
                                <div
                                    key={index}
                                    className="flex gap-4 rounded-[1.5rem] border border-slate-200 bg-[#f3f6fb] p-5"
                                >
                                    <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-900 font-display text-lg font-semibold text-cyan-300">
                                        {index + 1}
                                    </div>
                                    <div className="min-w-0 flex-1 space-y-2">
                                        <EditableText
                                            as="h3"
                                            label={`Subject ${index + 1} title`}
                                            editing={editMode}
                                            value={subject.title}
                                            onChange={(value) => updateField(`subjects.${index}.title`, value)}
                                            className="font-display font-semibold"
                                        />
                                        <EditableText
                                            as="p"
                                            label={`Subject ${index + 1} body`}
                                            editing={editMode}
                                            value={subject.body}
                                            onChange={(value) => updateField(`subjects.${index}.body`, value)}
                                            className="leading-relaxed"
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="levels">
                <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                    <EditableText
                        as="h2"
                        label="Levels heading"
                        editing={editMode}
                        value={blocks.levelsHeading}
                        onChange={(value) => updateField('levelsHeading', value)}
                        className="font-display font-semibold tracking-tight"
                    />
                    <div className="mt-10 grid gap-4 md:grid-cols-3">
                        {(blocks.levels || []).map((level, index) => (
                            <ItemCard
                                key={index}
                                editMode={editMode}
                                item={level}
                                pathPrefix="levels"
                                updateField={updateField}
                                index={index}
                                accent={index === 1 ? 'amber' : 'cyan'}
                            />
                        ))}
                    </div>
                </section>
            </EditablePageSections.Block>
        </EditablePageSections>
    );
}
