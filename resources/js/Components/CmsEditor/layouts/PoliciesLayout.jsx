import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { LightHero } from './shared';

export default function PoliciesLayout({ editMode, blocks, updateField, imageUploadUrl }) {
    return (
        <EditablePageSections
            editMode={editMode}
            blocks={blocks}
            updateField={updateField}
            imageUploadUrl={imageUploadUrl}
        >
            <EditablePageSections.Block name="hero">
                <LightHero editMode={editMode} blocks={blocks} updateField={updateField} />
            </EditablePageSections.Block>

            <EditablePageSections.Block name="sections">
                <section className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                    <EditableText
                        as="h2"
                        label="Sections heading"
                        editing={editMode}
                        value={blocks.sectionsHeading}
                        onChange={(value) => updateField('sectionsHeading', value)}
                        className="font-display font-semibold tracking-tight"
                    />

                    <div className="mt-10 space-y-4">
                        {(blocks.sections || []).map((section, index) => (
                            <article
                                key={index}
                                className="rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_14px_36px_-30px_rgba(15,23,42,0.35)]"
                            >
                                <div className="flex gap-4">
                                    <div className="mt-1 h-full w-1 shrink-0 rounded-full bg-gradient-to-b from-sky-500 to-cyan-300" />
                                    <div className="min-w-0 flex-1 space-y-2">
                                        <EditableText
                                            as="h3"
                                            label={`Policy ${index + 1} title`}
                                            editing={editMode}
                                            value={section.title}
                                            onChange={(value) => updateField(`sections.${index}.title`, value)}
                                            className="font-display font-semibold"
                                        />
                                        <EditableText
                                            as="p"
                                            label={`Policy ${index + 1} body`}
                                            editing={editMode}
                                            value={section.body}
                                            onChange={(value) => updateField(`sections.${index}.body`, value)}
                                            className="leading-relaxed"
                                        />
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                </section>
            </EditablePageSections.Block>
        </EditablePageSections>
    );
}
