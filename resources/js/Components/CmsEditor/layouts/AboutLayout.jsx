import EditableImage from '../EditableImage';
import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { DarkHero, ItemCard } from './shared';

export default function AboutLayout({ editMode, blocks, updateField, imageUploadUrl }) {
    return (
        <EditablePageSections
            editMode={editMode}
            blocks={blocks}
            updateField={updateField}
            imageUploadUrl={imageUploadUrl}
        >
            <EditablePageSections.Block name="hero">
                <DarkHero editMode={editMode} blocks={blocks} updateField={updateField}>
                    <EditableImage
                        editing={editMode}
                        value={blocks.heroImage}
                        slot="heroImage"
                        uploadUrl={imageUploadUrl}
                        onChange={(value) => updateField('heroImage', value)}
                        className="aspect-[4/3] w-full rounded-[2rem] border border-white/10 shadow-[0_30px_80px_-40px_rgba(0,212,254,0.55)]"
                    />
                </DarkHero>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="story">
                <section className="mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:items-center lg:py-20">
                    <EditableImage
                        editing={editMode}
                        value={blocks.storyImage}
                        slot="storyImage"
                        uploadUrl={imageUploadUrl}
                        onChange={(value) => updateField('storyImage', value)}
                        className="aspect-[5/4] w-full rounded-[2rem] border border-slate-200 bg-white shadow-[0_24px_60px_-36px_rgba(15,23,42,0.35)]"
                    />
                    <div className="space-y-4">
                        <EditableText
                            as="h2"
                            label="Story heading"
                            editing={editMode}
                            value={blocks.storyHeading}
                            onChange={(value) => updateField('storyHeading', value)}
                            className="font-display font-semibold tracking-tight"
                        />
                        <EditableText
                            as="p"
                            label="Story body"
                            editing={editMode}
                            value={blocks.storyBody}
                            onChange={(value) => updateField('storyBody', value)}
                            className="leading-relaxed"
                        />
                    </div>
                </section>
            </EditablePageSections.Block>

            <EditablePageSections.Block name="pillars">
                <section className="border-t border-slate-200/80 bg-white">
                    <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                        <EditableText
                            as="h2"
                            label="Pillars heading"
                            editing={editMode}
                            value={blocks.pillarsHeading}
                            onChange={(value) => updateField('pillarsHeading', value)}
                            className="font-display font-semibold tracking-tight"
                        />
                        <div className="mt-10 grid gap-6 md:grid-cols-3">
                            {(blocks.pillars || []).map((pillar, index) => (
                                <ItemCard
                                    key={index}
                                    editMode={editMode}
                                    item={pillar}
                                    pathPrefix="pillars"
                                    updateField={updateField}
                                    index={index}
                                />
                            ))}
                        </div>
                    </div>
                </section>
            </EditablePageSections.Block>
        </EditablePageSections>
    );
}
