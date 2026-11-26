import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { LightHero } from './shared';

export default function TermsLayout({ editMode, blocks, updateField, imageUploadUrl }) {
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

            <EditablePageSections.Block name="intro">
                <section className="mx-auto max-w-3xl px-4 pb-6 pt-10 sm:px-6">
                    <EditableText
                        as="p"
                        label="Intro body"
                        editing={editMode}
                        value={blocks.introBody}
                        onChange={(value) => updateField('introBody', value)}
                        className="leading-relaxed"
                    />
                </section>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="clauses">
                <section className="mx-auto max-w-3xl px-4 pb-16 sm:px-6">
                    <EditableText
                        as="h2"
                        label="Clauses heading"
                        editing={editMode}
                        value={blocks.clausesHeading}
                        onChange={(value) => updateField('clausesHeading', value)}
                        className="font-display font-semibold tracking-tight"
                    />

                    <div className="mt-8 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
                        {(blocks.clauses || []).map((clause, index) => (
                            <div key={index} className="grid gap-3 px-5 py-5 sm:grid-cols-[4rem_1fr] sm:gap-6">
                                <div className="font-display text-2xl font-semibold text-slate-300">
                                    {String(index + 1).padStart(2, '0')}
                                </div>
                                <div className="space-y-2">
                                    <EditableText
                                        as="h3"
                                        label={`Clause ${index + 1} title`}
                                        editing={editMode}
                                        value={clause.title}
                                        onChange={(value) => updateField(`clauses.${index}.title`, value)}
                                        className="font-display font-semibold"
                                    />
                                    <EditableText
                                        as="p"
                                        label={`Clause ${index + 1} body`}
                                        editing={editMode}
                                        value={clause.body}
                                        onChange={(value) => updateField(`clauses.${index}.body`, value)}
                                        className="leading-relaxed"
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            </EditablePageSections.Block>
        </EditablePageSections>
    );
}
