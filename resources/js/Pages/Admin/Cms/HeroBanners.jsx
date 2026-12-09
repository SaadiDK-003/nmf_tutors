import { useForm, usePage } from '@inertiajs/react';
import AppLayout from '../../../Layouts/AppLayout';
import { Field, PageHeader, Panel, PanelHeader, buttonClass, inputClass } from '../../../Components/ui';
import { focusFirstFieldError } from '../../../lib/focusFirstFieldError';
import { cmsImageMaxLabel } from '../../../lib/uploadHints';

export default function HeroBanners({ desktop, mobile }) {
    const { uploadLimits } = usePage().props;
    const cmsMax = cmsImageMaxLabel(uploadLimits);
    const { data, setData, post, processing, errors, progress } = useForm({
        alt: desktop?.alt || mobile?.alt || '',
        desktop_image: null,
        mobile_image: null,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/admin/cms/hero-banners', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setData((current) => ({
                    ...current,
                    desktop_image: null,
                    mobile_image: null,
                }));
            },
            onError: () => queueMicrotask(focusFirstFieldError)
        });
    };

    return (
        <AppLayout title="Hero banners">
            <PageHeader
                title="Homepage hero banners"
                description="Upload the desktop and mobile art for the homepage hero. Changes appear on the public site immediately."
            />

            <form onSubmit={submit} className="space-y-6">
                <Panel>
                    <PanelHeader
                        title="Alt text"
                        description="Shared accessibility text for both banners."
                    />
                    <Field label="Image description" error={errors.alt}>
                        <input
                            className={inputClass}
                            type="text"
                            value={data.alt}
                            onChange={(e) => setData('alt', e.target.value)}
                            required
                            maxLength={255}
                        />
                    </Field>
                </Panel>

                <div className="grid gap-6 xl:grid-cols-2">
                    <Panel>
                        <PanelHeader
                            title="Desktop banner"
                            description={`Wide landscape art · PNG, JPG, or WebP · max ${cmsMax}`}
                        />
                        <div className="mb-4 overflow-hidden rounded-2xl border border-slate-200 bg-[#07111f]">
                            <img
                                src={
                                    data.desktop_image
                                        ? URL.createObjectURL(data.desktop_image)
                                        : desktop.src
                                }
                                alt={data.alt || 'Desktop hero banner preview'}
                                className="block h-auto w-full object-contain"
                            />
                        </div>
                        <Field label="Replace desktop image" error={errors.desktop_image}>
                            <input
                                className={inputClass}
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) => setData('desktop_image', e.target.files?.[0] ?? null)}
                            />
                        </Field>
                    </Panel>

                    <Panel>
                        <PanelHeader
                            title="Mobile banner"
                            description={`Portrait art for phones · PNG, JPG, or WebP · max ${cmsMax}`}
                        />
                        <div className="mb-4 flex justify-center overflow-hidden rounded-2xl border border-slate-200 bg-[#07111f] p-4">
                            <img
                                src={
                                    data.mobile_image
                                        ? URL.createObjectURL(data.mobile_image)
                                        : mobile.src
                                }
                                alt={data.alt || 'Mobile hero banner preview'}
                                className="block h-auto w-full max-w-xs object-contain"
                            />
                        </div>
                        <Field label="Replace mobile image" error={errors.mobile_image}>
                            <input
                                className={inputClass}
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) => setData('mobile_image', e.target.files?.[0] ?? null)}
                            />
                        </Field>
                    </Panel>
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <button type="submit" className={buttonClass} disabled={processing}>
                        {processing ? 'Saving…' : 'Save banners'}
                    </button>
                    {progress && (
                        <span className="text-xs font-medium text-slate-500">
                            Uploading {progress.percentage}%
                        </span>
                    )}
                </div>
            </form>
        </AppLayout>
    );
}
