<?php

namespace App\Support;

use Illuminate\Validation\Validator;

trait ValidatesTeacherAvailability
{
    protected function prepareAvailabilityInput(): void
    {
        $availability = $this->input('availability');

        if (is_string($availability) && $availability !== '') {
            $decoded = json_decode($availability, true);
            if (is_array($decoded)) {
                $this->merge(['availability' => $decoded]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function availabilityRules(bool $required = true): array
    {
        return [
            'availability' => [$required ? 'required' : 'nullable', 'array', 'min:1'],
            'availability.*.day' => ['required', 'string', 'in:'.implode(',', AvailabilityFormatter::DAY_ORDER)],
            'availability.*.start' => ['required', 'date_format:H:i'],
            'availability.*.end' => ['required', 'date_format:H:i'],
        ];
    }

    protected function validateAvailabilitySlotOrder(Validator $validator): void
    {
        $slots = $this->input('availability', []);
        if (! is_array($slots)) {
            return;
        }

        foreach ($slots as $index => $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $start = (string) ($slot['start'] ?? '');
            $end = (string) ($slot['end'] ?? '');
            if ($start !== '' && $end !== '' && $end <= $start) {
                $validator->errors()->add(
                    "availability.{$index}.end",
                    'End time must be after the start time.',
                );
            }
        }
    }
}
