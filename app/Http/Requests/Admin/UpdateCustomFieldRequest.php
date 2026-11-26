<?php

namespace App\Http\Requests\Admin;

use App\Enums\CustomFieldType;
use App\Models\CustomField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCustomFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var CustomField $field */
        $field = $this->route('customField');

        return [
            'label' => ['required', 'string', 'max:120'],
            'name' => ['nullable', 'string', 'max:80', 'alpha_dash', Rule::unique('custom_fields', 'name')->ignore($field->id)],
            'type' => ['required', Rule::enum(CustomFieldType::class)],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:120'],
            'placeholder' => ['nullable', 'string', 'max:180'],
            'help_text' => ['nullable', 'string', 'max:255'],
            'applies_to' => ['required', Rule::in(['both', 'teacher', 'student'])],
            'is_required' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = CustomFieldType::tryFrom((string) $this->input('type'));
            if ($type?->requiresOptions()) {
                $options = collect($this->input('options', []))
                    ->map(fn ($option) => trim((string) $option))
                    ->filter();

                if ($options->count() < 2) {
                    $validator->errors()->add('options', 'Add at least two options for this field type.');
                }
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_required' => $this->boolean('is_required'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
