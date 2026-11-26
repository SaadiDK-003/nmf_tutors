import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { DarkHero } from './shared';

export default function StepsLayout({ editMode, blocks, updateField, imageUploadUrl }) {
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

            <EditablePageSections.Block name="steps">
                <section className="mx-auto max-w-3xl px-4 py-16 sm:px-6">
                    <EditableText
                        as="h2"
                        label="Steps heading"
                        editing={editMode}
                        value={blocks.stepsHeading}
                        onChange={(value) => updateField('stepsHeading', value)}
                        className="font-display font-semibold tracking-tight"
                    />

                    <ol className="relative mt-12 space-y-0 border-l-2 border-cyan-200 pl-8">
                        {(blocks.steps || []).map((step, index) => (
                            <li key={index} className="relative pb-10 last:pb-0">
                                <span className="absolute -left-[2.55rem] top-1 flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-sm font-semibold text-cyan-300 ring-4 ring-[#f3f6fb]">
                                    {index + 1}
                                </span>
                                <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_16px_36px_-30px_rgba(15,23,42,0.4)]">
                                    <EditableText
                                        as="h3"
                                        label={`Step ${index + 1} title`}
                                        editing={editMode}
                                        value={step.title}
                                        onChange={(value) => updateField(`steps.${index}.title`, value)}
                                        className="font-display font-semibold"
                                    />
                                    <div className="mt-2">
                                        <EditableText
                                            as="p"
                                            label={`Step ${index + 1} body`}
                                            editing={editMode}
                                            value={step.body}
                                            onChange={(value) => updateField(`steps.${index}.body`, value)}
                                            className="leading-relaxed"
                                        />
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="closing">
                <section className="border-t border-slate-200/80 bg-[linear-gradient(160deg,#070c18_0%,#0b132b_55%,#111e3e_100%)]">
                    <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6">
                        <EditableText
                            as="h2"
                            label="Closing heading"
                            editing={editMode}
                            value={blocks.closingHeading}
                            onChange={(value) => updateField('closingHeading', value)}
                            className="font-display font-semibold tracking-tight"
                        />
                        <div className="mt-4">
                            <EditableText
                                as="p"
                                label="Closing body"
                                editing={editMode}
                                value={blocks.closingBody}
                                onChange={(value) => updateField('closingBody', value)}
                                className="leading-relaxed"
                            />
                        </div>
                    </div>
                </section>
            </EditablePageSections.Block>
        </EditablePageSections>
    );
}
