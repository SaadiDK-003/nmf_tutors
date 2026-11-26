import EditableText from '../EditableText';

export function DarkHero({ editMode, blocks, updateField, children = null }) {
    return (
        <section className="relative overflow-hidden border-b border-slate-200/80 bg-[linear-gradient(160deg,#070c18_0%,#0b132b_45%,#111e3e_100%)]">
            <div className="pointer-events-none absolute inset-0 opacity-35 [background-image:radial-gradient(circle_at_18%_20%,rgba(0,212,254,0.35),transparent_42%),radial-gradient(circle_at_82%_8%,rgba(245,158,11,0.22),transparent_36%)]" />
            <div className={`relative mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-24 ${children ? 'grid gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:items-center' : ''}`}>
                <div className="fade-in space-y-5">
                    <EditableText
                        as="h1"
                        label="Hero title"
                        editing={editMode}
                        value={blocks.heroTitle}
                        onChange={(value) => updateField('heroTitle', value)}
                        className="font-display font-semibold tracking-tight"
                    />
                    <EditableText
                        as="p"
                        label="Hero lead"
                        editing={editMode}
                        value={blocks.heroLead}
                        onChange={(value) => updateField('heroLead', value)}
                        className="max-w-xl leading-relaxed"
                    />
                </div>
                {children}
            </div>
        </section>
    );
}

export function LightHero({ editMode, blocks, updateField }) {
    return (
        <section className="border-b border-slate-200/80 bg-[#f3f6fb]">
            <div className="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:py-20">
                <EditableText
                    as="h1"
                    label="Hero title"
                    editing={editMode}
                    value={blocks.heroTitle}
                    onChange={(value) => updateField('heroTitle', value)}
                    className="font-display font-semibold tracking-tight"
                />
                <div className="mt-4">
                    <EditableText
                        as="p"
                        label="Hero lead"
                        editing={editMode}
                        value={blocks.heroLead}
                        onChange={(value) => updateField('heroLead', value)}
                        className="leading-relaxed"
                    />
                </div>
            </div>
        </section>
    );
}

export function ItemCard({ editMode, item, pathPrefix, updateField, index, accent = 'cyan' }) {
    const accents = {
        cyan: 'from-cyan-400 to-sky-600',
        amber: 'from-amber-400 to-orange-500',
        navy: 'from-slate-700 to-slate-900',
    };

    if (!item?.title || !item?.body) {
        return null;
    }

    return (
        <div className="rounded-[1.5rem] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_-34px_rgba(15,23,42,0.35)]">
            <div className={`mb-4 h-1.5 w-10 rounded-full bg-gradient-to-r ${accents[accent] || accents.cyan}`} />
            <EditableText
                as="h3"
                label={`Item ${index + 1} title`}
                editing={editMode}
                value={item.title}
                onChange={(value) => updateField(`${pathPrefix}.${index}.title`, value)}
                className="font-display font-semibold"
            />
            <div className="mt-3">
                <EditableText
                    as="p"
                    label={`Item ${index + 1} body`}
                    editing={editMode}
                    value={item.body}
                    onChange={(value) => updateField(`${pathPrefix}.${index}.body`, value)}
                    className="leading-relaxed"
                />
            </div>
        </div>
    );
}
