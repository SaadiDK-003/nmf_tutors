import { useState } from 'react';
import { Form } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import TeacherAvailabilityPicker from '../../Components/registration/TeacherAvailabilityPicker';
import { focusFirstFieldError } from '../../lib/focusFirstFieldError';
import { Field, PageHeader, Panel, buttonClass } from '../../Components/ui';

export default function Availability({ availability_slots = [], availability_label = '' }) {
    const [slots, setSlots] = useState(availability_slots);

    return (
        <AppLayout title="Availability">
            <PageHeader
                title="My availability"
                description="Keep your preferred teaching days and times up to date for scheduling."
            />

            <div data-tour="availability-form">
            <Panel>
                {availability_label && (
                    <p className="mb-4 text-sm text-slate-600">
                        Current: <span className="font-medium text-slate-900">{availability_label}</span>
                    </p>
                )}

                <Form
                    action="/teacher/availability"
                    method="put"
                    className="space-y-4"
                    options={{ preserveScroll: true }}
                    onError={() => queueMicrotask(focusFirstFieldError)}
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Available days & times"
                                error={errors.availability || null}
                            >
                                <TeacherAvailabilityPicker
                                    name="availability"
                                    value={slots}
                                    errors={errors}
                                    onChange={setSlots}
                                />
                            </Field>
                            <button className={buttonClass} disabled={processing || slots.length === 0}>
                                {processing ? 'Saving…' : 'Save availability'}
                            </button>
                        </>
                    )}
                </Form>
            </Panel>
            </div>
        </AppLayout>
    );
}
