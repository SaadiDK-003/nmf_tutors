import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { DarkHero } from './shared';

export default function PrivacyLayout({ editMode, blocks, updateField, imageUploadUrl }) {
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

            <EditablePageSections.Block name="practices">
                <section className="border-y border-slate-200/80 bg-white">
                    <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                        <EditableText
                            as="h2"
                            label="Practices heading"
                            editing={editMode}
                            value={blocks.practicesHeading}
                            onChange={(value) => updateField('practicesHeading', value)}
                            className="font-display font-semibold tracking-tight"
                        />
                        <div className="mt-10 grid gap-6 md:grid-cols-3">
                            {(blocks.practices || []).map((practice, index) => (
                                <div key={index} className="rounded-[1.5rem] border border-slate-200 bg-[#f3f6fb] p-6">
                                    <div className="mb-4 inline-flex rounded-full bg-cyan-100 px-3 py-1 text-xs font-semibold text-cyan-800">
                                        {String(index + 1).padStart(2, '0')}
                                    </div>
                                    <EditableText
                                        as="h3"
                                        label={`Practice ${index + 1} title`}
                                        editing={editMode}
                                        value={practice.title}
                                        onChange={(value) => updateField(`practices.${index}.title`, value)}
                                        className="font-display font-semibold"
                                    />
                                    <div className="mt-3">
                                        <EditableText
                                            as="p"
                                            label={`Practice ${index + 1} body`}
                                            editing={editMode}
                                            value={practice.body}
                                            onChange={(value) => updateField(`practices.${index}.body`, value)}
                                            className="leading-relaxed"
                                        />
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="contact">
                <section className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                    <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-4">
                        <EditableText
                            as="p"
                            label="Contact note"
                            editing={editMode}
                            value={blocks.contactNote}
                            onChange={(value) => updateField('contactNote', value)}
                            className="leading-relaxed"
                        />
                    </div>
                </section>
            </EditablePageSections.Block>
        </EditablePageSections>
    );
}
