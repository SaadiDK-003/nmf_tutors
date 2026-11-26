<?php

namespace App\Http\Requests\Teacher;

use App\Support\ValidatesTeacherAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAvailabilityRequest extends FormRequest
{
    use ValidatesTeacherAvailability;

    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareAvailabilityInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->availabilityRules(required: true);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateAvailabilitySlotOrder($validator));
    }
}
