import { Link, usePage } from '@inertiajs/react';
import { lazy, Suspense, useState } from 'react';
import TestimonialsCarousel from '../../TestimonialsCarousel';
import YouTubeEmbed from '../../YouTubeEmbed';
import EditablePageSections from '../EditablePageSections';
import EditableText from '../EditableText';
import { ItemCard } from './shared';
import { FounderCard, TeacherCard, useTeamProfileDialog } from './TeamProfiles';

const TEACHERS_HOME_PREVIEW = 6;

// Defer demo form (phone + subject selects) until the visitor opens it.
const BookDemoModal = lazy(() => import('../../BookDemoModal'));

function SectionHeading({
    editMode,
    heading,
    lead,
    headingPath,
    leadPath,
    updateField,
    headingLabel,
    leadLabel,
    align = 'left',
}) {
    const centered = align === 'center';

    return (
        <div className={`max-w-2xl ${centered ? 'mx-auto text-center' : ''}`}>
            <EditableText
                as="h2"
                label={headingLabel}
                editing={editMode}
                value={heading}
                onChange={(value) => updateField(headingPath, value)}
                className="font-display font-semibold tracking-tight"
            />
            <div className={`mt-3 ${centered ? 'mx-auto' : ''}`}>
                <EditableText
                    as="p"
                    label={leadLabel}
                    editing={editMode}
                    value={lead}
                    onChange={(value) => updateField(leadPath, value)}
                    className="leading-relaxed"
                />
            </div>
        </div>
    );
}

/** Public visitors only see a section when it has real items; editors always see it. */
function showSection(editMode, hasContent) {
    return editMode || hasContent;
}

function hasItems(items) {
    return Array.isArray(items) && items.length > 0;
}

export default function HomeLayout({
    editMode,
    blocks,
    updateField,
    imageUploadUrl,
    videoTestimonials = [],
    teamTeachers = [],
    demoCatalogs = { taxonomy: [], subjects: [] },
}) {
    const { features } = usePage().props;
    const phase = features?.phase ?? 1;
    const studentRegisterHref = phase >= 3 ? '/register/student' : '/contact';
    const teacherRegisterHref = phase >= 3 ? '/register/teacher' : '/contact';
    const [bookDemoOpen, setBookDemoOpen] = useState(false);
    const { dialog: teamDialog, openFounder, openTeacher } = useTeamProfileDialog();
    const heroBanner = {
        src: blocks.heroBackground?.src || '/images/home/live-online-tutoring-banner.webp',
        alt: blocks.heroBackground?.alt || 'Live online tutoring for O Levels, IGCSE, A Levels, IB and more',
    };
    const heroBannerMobile = {
        src: blocks.heroBackgroundMobile?.src || '/images/home/live-online-tutoring-banner-mobile.webp',
        alt:
            blocks.heroBackgroundMobile?.alt ||
            blocks.heroBackground?.alt ||
            'Live online tutoring for O Levels, IGCSE, A Levels, IB and more',
    };
    const showProgrammes = showSection(editMode, hasItems(blocks.programmes));
    const showWhy = showSection(editMode, hasItems(blocks.whyChoose));
    const missionText = typeof blocks.missionBody?.text === 'string' ? blocks.missionBody.text.trim() : '';
    const visionText = typeof blocks.visionBody?.text === 'string' ? blocks.visionBody.text.trim() : '';
    const showMissionVision = showSection(editMode, missionText !== '' || visionText !== '');
    const showFounders = showSection(editMode, hasItems(blocks.founders));
    const showTeachers = showSection(editMode, teamTeachers.length > 0);
    const showTestimonials = showSection(editMode, videoTestimonials.length > 0);
    const teachersToShow = editMode ? teamTeachers : teamTeachers.slice(0, TEACHERS_HOME_PREVIEW);
    const showTeachersViewMore = !editMode && teamTeachers.length > TEACHERS_HOME_PREVIEW;

    const moveFounder = (index, direction) => {
        const founders = Array.isArray(blocks.founders) ? [...blocks.founders] : [];
        const swapIndex = direction === 'left' ? index - 1 : index + 1;

        if (swapIndex < 0 || swapIndex >= founders.length) {
            return;
        }

        const current = founders[index];
        founders[index] = founders[swapIndex];
        founders[swapIndex] = current;
        updateField('founders', founders);
    };

    return (
        <>
        <EditablePageSections
            editMode={editMode}
            blocks={blocks}
            updateField={updateField}
            imageUploadUrl={imageUploadUrl}
        >
            <EditablePageSections.Block name="hero">
                {/* Desktop + mobile art-directed banners; CTAs sit on-image under the feature boxes. */}
                <section className="relative isolate overflow-hidden border-b border-white/10 bg-[#07111f]">
                    <div className="relative w-full">
                        <picture>
                            <source
                                media="(max-width: 767px)"
                                srcSet={heroBannerMobile.src}
                                width={1024}
                                height={1536}
                            />
                            <img
                                src={heroBanner.src}
                                alt={heroBanner.alt}
                                className="block h-auto w-full select-none"
                                width={2167}
                                height={725}
                                loading="eager"
                                fetchPriority="high"
                                decoding="async"
                            />
                        </picture>

                        {editMode && (
                            <div className="absolute top-3 right-3 z-10 pointer-events-auto">
                                <Link
                                    href="/admin/cms/hero-banners"
                                    className="rounded-lg bg-black/70 px-3 py-1.5 text-xs font-semibold text-amber-100 shadow-sm backdrop-blur-sm transition hover:bg-black/80"
                                >
                                    Manage banners in admin →
                                </Link>
                            </div>
                        )}

                        <div className="pointer-events-none absolute inset-0">
                            {/* Mobile: centered under the icon grid. Desktop: bottom-left under the boxes. */}
                            <div className="pointer-events-auto absolute top-1/2 left-1/2 flex w-[92%] max-w-md -translate-x-1/2 flex-row flex-wrap items-stretch justify-center gap-2 md:top-auto md:bottom-[13%] md:left-[10%] md:w-auto md:max-w-[70%] md:translate-x-0 md:justify-start 2xl:left-[12%]">
                                <Link
                                    href={studentRegisterHref}
                                    className="inline-flex flex-1 cursor-pointer items-center justify-center whitespace-nowrap rounded-xl bg-[#f0c14b] px-4 py-3 text-center text-sm font-bold text-[#0a1628] shadow-[0_6px_18px_-8px_rgba(0,0,0,0.7)] transition hover:bg-[#f6d06a] sm:text-base md:min-w-[11rem] md:flex-none md:px-6 md:py-3.5"
                                >
                                    <EditableText
                                        as="span"
                                        label="Primary CTA"
                                        editing={editMode}
                                        value={blocks.heroPrimaryCta}
                                        onChange={(value) => updateField('heroPrimaryCta', value)}
                                        className="font-bold"
                                    />
                                </Link>
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (!editMode) {
                                            void import('../../BookDemoModal');
                                            setBookDemoOpen(true);
                                        }
                                    }}
                                    className="inline-flex flex-1 cursor-pointer items-center justify-center whitespace-nowrap rounded-xl bg-white px-4 py-3 text-center text-sm font-bold text-[#0a1628] shadow-[0_6px_18px_-8px_rgba(0,0,0,0.7)] transition hover:bg-slate-100 sm:text-base md:min-w-[11rem] md:flex-none md:px-6 md:py-3.5"
                                >
                                    <EditableText
                                        as="span"
                                        label="Secondary CTA"
                                        editing={editMode}
                                        value={blocks.heroSecondaryCta}
                                        onChange={(value) => updateField('heroSecondaryCta', value)}
                                        className="font-bold"
                                    />
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </EditablePageSections.Block>

            {showMissionVision && (
                <EditablePageSections.Block name="mission-vision">
                    {/* Light band after dark hero — clear break so the two sections do not blend */}
                    <section className="relative border-b border-slate-200 bg-slate-50 shadow-[0_-10px_36px_-28px_rgba(15,23,42,0.28)]">
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <div className="mx-auto max-w-3xl text-center">
                                <EditableText
                                    as="h2"
                                    label="Mission and vision heading"
                                    editing={editMode}
                                    value={blocks.missionVisionHeading}
                                    onChange={(value) => updateField('missionVisionHeading', value)}
                                    className="font-display text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl"
                                />
                            </div>

                            <div className="mt-10 grid gap-5 lg:grid-cols-2 lg:gap-6">
                                <article className="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                                    <div
                                        className="absolute inset-y-0 left-0 w-1 bg-sky-600"
                                        aria-hidden
                                    />
                                    <EditableText
                                        as="p"
                                        label="Mission label"
                                        editing={editMode}
                                        value={blocks.missionTitle}
                                        onChange={(value) => updateField('missionTitle', value)}
                                        className="text-xs font-semibold uppercase tracking-[0.18em] text-sky-700"
                                    />
                                    <div className="mt-4">
                                        <EditableText
                                            as="p"
                                            label="Mission statement"
                                            editing={editMode}
                                            value={blocks.missionBody}
                                            onChange={(value) => updateField('missionBody', value)}
                                            className="text-base leading-relaxed text-slate-600 sm:text-lg sm:leading-relaxed"
                                        />
                                    </div>
                                </article>

                                <article className="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                                    <div
                                        className="absolute inset-y-0 left-0 w-1 bg-amber-600"
                                        aria-hidden
                                    />
                                    <EditableText
                                        as="p"
                                        label="Vision label"
                                        editing={editMode}
                                        value={blocks.visionTitle}
                                        onChange={(value) => updateField('visionTitle', value)}
                                        className="text-xs font-semibold uppercase tracking-[0.18em] text-amber-800"
                                    />
                                    <div className="mt-4">
                                        <EditableText
                                            as="p"
                                            label="Vision statement"
                                            editing={editMode}
                                            value={blocks.visionBody}
                                            onChange={(value) => updateField('visionBody', value)}
                                            className="text-base leading-relaxed text-slate-600 sm:text-lg sm:leading-relaxed"
                                        />
                                    </div>
                                </article>
                            </div>
                        </div>
                    </section>
                </EditablePageSections.Block>
            )}

            {showProgrammes && (
                <EditablePageSections.Block name="programmes">
                    <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                        <SectionHeading
                            editMode={editMode}
                            heading={blocks.programmesHeading}
                            lead={blocks.programmesLead}
                            headingPath="programmesHeading"
                            leadPath="programmesLead"
                            updateField={updateField}
                            headingLabel="Programmes heading"
                            leadLabel="Programmes lead"
                        />
                        <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {(blocks.programmes || []).map((item, index) => (
                                <ItemCard
                                    key={index}
                                    editMode={editMode}
                                    item={item}
                                    pathPrefix="programmes"
                                    updateField={updateField}
                                    index={index}
                                    accent={index % 2 === 0 ? 'cyan' : 'amber'}
                                />
                            ))}
                        </div>
                    </section>
                </EditablePageSections.Block>
            )}

            {showWhy && (
                <EditablePageSections.Block name="why">
                    <section className="relative overflow-hidden border-y border-slate-200/80 bg-[linear-gradient(180deg,#ffffff_0%,#f8fafc_48%,#eef6fb_100%)]">
                        <div
                            className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-sky-300/70 to-transparent"
                            aria-hidden
                        />
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <SectionHeading
                                editMode={editMode}
                                heading={blocks.whyHeading}
                                lead={blocks.whyLead}
                                headingPath="whyHeading"
                                leadPath="whyLead"
                                updateField={updateField}
                                headingLabel="Why heading"
                                leadLabel="Why lead"
                            />
                            <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                                {(blocks.whyChoose || []).map((item, index) => {
                                    if (!item?.title || !item?.body) {
                                        return null;
                                    }

                                    const accent =
                                        ['text-sky-600', 'text-cyan-600', 'text-amber-600', 'text-sky-700', 'text-cyan-700', 'text-amber-700'][
                                            index % 6
                                        ];

                                    return (
                                        <article
                                            key={index}
                                            className="group relative flex h-full flex-col rounded-2xl border border-slate-200/90 bg-white/90 p-5 shadow-[0_18px_40px_-34px_rgba(15,23,42,0.3)] transition duration-300 hover:-translate-y-0.5 hover:border-sky-200 hover:shadow-[0_24px_50px_-30px_rgba(2,132,199,0.35)] sm:p-6"
                                        >
                                            <div className="mb-4 flex items-center gap-3">
                                                <span
                                                    className={`font-display text-2xl font-semibold tabular-nums tracking-tight ${accent}`}
                                                >
                                                    {String(index + 1).padStart(2, '0')}
                                                </span>
                                                <span className="h-px flex-1 bg-gradient-to-r from-slate-200 to-transparent" aria-hidden />
                                            </div>
                                            <EditableText
                                                as="h3"
                                                label={`Why item ${index + 1} title`}
                                                editing={editMode}
                                                value={item.title}
                                                onChange={(value) => updateField(`whyChoose.${index}.title`, value)}
                                                className="font-display text-lg font-semibold tracking-tight text-slate-900"
                                            />
                                            <div className="mt-2.5">
                                                <EditableText
                                                    as="p"
                                                    label={`Why item ${index + 1} body`}
                                                    editing={editMode}
                                                    value={item.body}
                                                    onChange={(value) => updateField(`whyChoose.${index}.body`, value)}
                                                    className="text-sm leading-relaxed text-slate-600"
                                                />
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        </div>
                    </section>
                </EditablePageSections.Block>
            )}

            {showFounders && (
                <EditablePageSections.Block name="founders">
                    <section className="relative overflow-hidden bg-[linear-gradient(180deg,#f8fafc_0%,#ffffff_55%,#f1f5f9_100%)]">
                        <div className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-sky-300/60 to-transparent" />
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <SectionHeading
                                editMode={editMode}
                                heading={blocks.foundersHeading}
                                lead={blocks.foundersLead}
                                headingPath="foundersHeading"
                                leadPath="foundersLead"
                                updateField={updateField}
                                headingLabel="Founders heading"
                                leadLabel="Founders lead"
                            />
                            <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                {(blocks.founders || []).map((founder, index) => (
                                    <FounderCard
                                        key={founder?.photo?.src || founder?.name?.text || index}
                                        editMode={editMode}
                                        founder={founder}
                                        index={index}
                                        updateField={updateField}
                                        imageUploadUrl={imageUploadUrl}
                                        onOpen={() => openFounder(founder)}
                                        canMoveLeft={index > 0}
                                        canMoveRight={index < (blocks.founders?.length ?? 0) - 1}
                                        onMove={(direction) => moveFounder(index, direction)}
                                    />
                                ))}
                            </div>
                        </div>
                    </section>
                </EditablePageSections.Block>
            )}

            {showTeachers && (
                <EditablePageSections.Block name="teachers">
                    <section className="border-y border-slate-200/80 bg-white">
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <div className="flex flex-wrap items-end justify-between gap-4">
                                <SectionHeading
                                    editMode={editMode}
                                    heading={blocks.teachersHeading}
                                    lead={blocks.teachersLead}
                                    headingPath="teachersHeading"
                                    leadPath="teachersLead"
                                    updateField={updateField}
                                    headingLabel="Teachers heading"
                                    leadLabel="Teachers lead"
                                />
                                <div className="flex flex-wrap items-center gap-4">
                                    {editMode && (
                                        <Link
                                            href="/admin/cms/teachers"
                                            className="text-sm font-semibold text-amber-700 hover:text-amber-800"
                                        >
                                            Manage teachers in admin →
                                        </Link>
                                    )}
                                </div>
                            </div>
                            {teamTeachers.length === 0 ? (
                                <p className="mt-10 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-6 py-12 text-center text-sm text-slate-500">
                                    Publish at least one teacher in Admin → CMS → Teachers to show this section on the
                                    site.
                                </p>
                            ) : (
                                <>
                                    <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                        {teachersToShow.map((teacher, index) => (
                                            <TeacherCard
                                                key={teacher.id ?? index}
                                                editMode={false}
                                                teacher={teacher}
                                                index={index}
                                                updateField={updateField}
                                                imageUploadUrl={imageUploadUrl}
                                                onOpen={() => openTeacher(teacher)}
                                            />
                                        ))}
                                    </div>
                                    {showTeachersViewMore && (
                                        <div className="mt-10 flex justify-center">
                                            <Link
                                                href="/teachers"
                                                className="inline-flex items-center rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-900 shadow-sm transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-900"
                                            >
                                                View more
                                            </Link>
                                        </div>
                                    )}
                                </>
                            )}
                        </div>
                    </section>
                </EditablePageSections.Block>
            )}

            {showTestimonials && (
                <EditablePageSections.Block name="testimonials">
                    <section className="border-y border-slate-200/80 bg-white">
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <div className="flex flex-wrap items-end justify-between gap-4">
                                <SectionHeading
                                    editMode={editMode}
                                    heading={blocks.testimonialsHeading}
                                    lead={blocks.testimonialsLead}
                                    headingPath="testimonialsHeading"
                                    leadPath="testimonialsLead"
                                    updateField={updateField}
                                    headingLabel="Testimonials heading"
                                    leadLabel="Testimonials lead"
                                />
                                {editMode && (
                                    <a
                                        href="/admin/cms/testimonials"
                                        className="text-sm font-semibold text-sky-700 hover:text-sky-800"
                                    >
                                        Manage YouTube testimonials →
                                    </a>
                                )}
                            </div>

                            {videoTestimonials.length === 0 ? (
                                <p className="mt-10 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-6 py-12 text-center text-sm text-slate-500">
                                    Publish at least one YouTube testimonial in Admin → CMS → Testimonials to show this section on the site.
                                </p>
                            ) : !editMode && videoTestimonials.length > 3 ? (
                                <TestimonialsCarousel items={videoTestimonials} />
                            ) : (
                                <div className="mt-10 grid items-start gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                    {videoTestimonials.map((item) => (
                                        <article
                                            key={item.id}
                                            className="flex w-full flex-col overflow-hidden rounded-[1.5rem] border border-slate-200 bg-[#070c18] shadow-[0_24px_60px_-36px_rgba(15,23,42,0.45)]"
                                        >
                                            <div className="relative h-[min(52vh,22rem)] w-full overflow-hidden bg-black sm:h-[min(48vh,24rem)]">
                                                <YouTubeEmbed embedUrl={item.embed_url} title={`${item.name} testimonial`} />
                                            </div>
                                            <div className="border-t border-white/10 bg-[#0b132b] px-5 py-4">
                                                <h3 className="font-display text-lg font-semibold text-white">{item.name}</h3>
                                                {item.detail && (
                                                    <p className="mt-0.5 text-sm font-medium text-cyan-300/90">{item.detail}</p>
                                                )}
                                                {item.quote && (
                                                    <p className="mt-2 text-sm leading-relaxed text-slate-300">“{item.quote}”</p>
                                                )}
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            )}
                        </div>
                    </section>
                </EditablePageSections.Block>
            )}

            {editMode ? (
                <EditablePageSections.Block name="final">
                    <section className="border-t border-slate-200/80 bg-[linear-gradient(180deg,#f8fafc_0%,#eef4fb_100%)]">
                        <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                            <p className="mb-4 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                Hidden on the public homepage
                            </p>
                            <SectionHeading
                                editMode={editMode}
                                heading={blocks.finalHeading}
                                lead={blocks.finalLead}
                                headingPath="finalHeading"
                                leadPath="finalLead"
                                updateField={updateField}
                                headingLabel="Final CTA heading"
                                leadLabel="Final CTA lead"
                            />
                            <div className="mt-8 grid gap-4 md:grid-cols-2">
                                <Link
                                    href={studentRegisterHref}
                                    className="group rounded-2xl border border-sky-200 bg-sky-50/60 p-6 transition hover:border-sky-400 hover:shadow-[0_18px_40px_-28px_rgba(2,132,199,0.45)]"
                                >
                                    <div className="text-xs font-semibold uppercase tracking-wide text-sky-700">Students</div>
                                    <EditableText
                                        as="div"
                                        label="Student CTA"
                                        editing={editMode}
                                        value={blocks.finalStudentCta}
                                        onChange={(value) => updateField('finalStudentCta', value)}
                                        className="mt-2 font-display text-2xl font-semibold text-slate-900 group-hover:text-sky-800"
                                    />
                                    <span className="mt-4 inline-block text-sm font-semibold text-sky-700">Open student form →</span>
                                </Link>
                                <Link
                                    href={teacherRegisterHref}
                                    className="group rounded-2xl border border-amber-200 bg-amber-50/70 p-6 transition hover:border-amber-400 hover:shadow-[0_18px_40px_-28px_rgba(245,158,11,0.45)]"
                                >
                                    <div className="text-xs font-semibold uppercase tracking-wide text-amber-800">Teachers</div>
                                    <EditableText
                                        as="div"
                                        label="Teacher CTA"
                                        editing={editMode}
                                        value={blocks.finalTeacherCta}
                                        onChange={(value) => updateField('finalTeacherCta', value)}
                                        className="mt-2 font-display text-2xl font-semibold text-slate-900 group-hover:text-amber-900"
                                    />
                                    <span className="mt-4 inline-block text-sm font-semibold text-amber-800">Open teacher form →</span>
                                </Link>
                            </div>
                        </div>
                    </section>
                </EditablePageSections.Block>
            ) : null}
        </EditablePageSections>
        {teamDialog}
        {bookDemoOpen ? (
            <Suspense fallback={null}>
                <BookDemoModal
                    open={bookDemoOpen}
                    onClose={() => setBookDemoOpen(false)}
                    catalogs={demoCatalogs}
                />
            </Suspense>
        ) : null}
        </>
    );
}
