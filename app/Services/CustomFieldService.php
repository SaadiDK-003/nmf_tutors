<?php

namespace App\Services;

use App\Enums\CustomFieldType;
use App\Enums\Role;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\User;
use App\Support\PrivateFileStorage;
use App\Support\UploadLimits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomFieldService
{
    /**
     * @return Collection<int, CustomField>
     */
    public function allOrdered(): Collection
    {
        return CustomField::query()->ordered()->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function adminPayload(): array
    {
        return $this->allOrdered()
            ->map(fn (CustomField $field) => $field->toAdminArray())
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activeFieldsForRole(string $role): array
    {
        return CustomField::query()
            ->active()
            ->forRole($role)
            ->ordered()
            ->get()
            ->map(fn (CustomField $field) => $field->toAdminArray())
            ->values()
            ->all();
    }

    /**
     * @return array<string, string|null>
     */
    public function valuesForUser(User $user): array
    {
        return CustomFieldValue::query()
            ->where('model_type', User::class)
            ->where('model_id', $user->id)
            ->with('field')
            ->get()
            ->mapWithKeys(function (CustomFieldValue $value) {
                $field = $value->field;
                if (! $field) {
                    return [];
                }

                if ($field->type === CustomFieldType::File && filled($value->value)) {
                    // Legacy public files keep /storage URLs; new private uploads have no public URL.
                    if (PrivateFileStorage::diskFor($value->value) === PrivateFileStorage::FALLBACK_DISK) {
                        return [$field->name => Storage::disk('public')->url($value->value)];
                    }

                    return [$field->name => null];
                }

                if ($field->type === CustomFieldType::Checkbox) {
                    return [$field->name => filter_var($value->value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0'];
                }

                return [$field->name => $value->value];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CustomField
    {
        $maxOrder = (int) CustomField::query()->max('sort_order');

        return CustomField::query()->create([
            ...$this->normalizeFieldData($data),
            'sort_order' => $maxOrder + 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CustomField $field, array $data): CustomField
    {
        $field->fill($this->normalizeFieldData($data));
        $field->save();

        return $field->fresh();
    }

    public function delete(CustomField $field): void
    {
        $paths = CustomFieldValue::query()
            ->where('custom_field_id', $field->id)
            ->whereNotNull('value')
            ->pluck('value');

        foreach ($paths as $path) {
            if ($field->type === CustomFieldType::File) {
                PrivateFileStorage::delete($path);
            }
        }

        $field->delete();
    }

    /**
     * @param  list<int|string>  $orderedIds
     */
    public function reorder(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            CustomField::query()
                ->whereKey($id)
                ->update(['sort_order' => $index + 1]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function validationRulesForRole(string $role, bool $isUpdate = false): array
    {
        $fields = CustomField::query()
            ->active()
            ->forRole($role)
            ->ordered()
            ->get();

        $rules = [];

        foreach ($fields as $field) {
            $key = 'custom_fields.'.$field->name;
            $fieldRules = [$field->is_required && ! $isUpdate ? 'required' : 'nullable'];

            if ($isUpdate && $field->is_required && $field->type !== CustomFieldType::File) {
                $fieldRules = ['required'];
            }

            if ($isUpdate && $field->type === CustomFieldType::File && $field->is_required) {
                $fieldRules = ['nullable'];
            }

            $fieldRules = array_merge($fieldRules, match ($field->type) {
                CustomFieldType::Text => ['string', 'max:255'],
                CustomFieldType::Email => ['email', 'max:255'],
                CustomFieldType::Phone => ['string', 'max:40'],
                CustomFieldType::Textarea => ['string', 'max:5000'],
                CustomFieldType::Checkbox => ['boolean'],
                CustomFieldType::Radio, CustomFieldType::Dropdown => [
                    'string',
                    Rule::in($field->options ?? []),
                ],
                CustomFieldType::File => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:'.UploadLimits::documentMaxKb()],
            });

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $submitted
     */
    public function syncForUser(User $user, array $submitted, Role|string $role): void
    {
        $roleValue = $role instanceof Role ? $role->value : $role;

        $fields = CustomField::query()
            ->active()
            ->forRole($roleValue)
            ->ordered()
            ->get();

        foreach ($fields as $field) {
            $raw = $submitted[$field->name] ?? null;

            if ($field->type === CustomFieldType::File) {
                if ($raw instanceof UploadedFile) {
                    $existing = CustomFieldValue::query()
                        ->where('custom_field_id', $field->id)
                        ->where('model_type', User::class)
                        ->where('model_id', $user->id)
                        ->first();

                    if ($existing && filled($existing->value)) {
                        PrivateFileStorage::delete($existing->value);
                    }

                    $path = PrivateFileStorage::store($raw, 'custom-fields/'.$user->id);

                    CustomFieldValue::query()->updateOrCreate(
                        [
                            'custom_field_id' => $field->id,
                            'model_type' => User::class,
                            'model_id' => $user->id,
                        ],
                        ['value' => $path],
                    );
                }

                continue;
            }

            if ($field->type === CustomFieldType::Checkbox) {
                $raw = filter_var($raw, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            }

            if ($raw === null || $raw === '') {
                CustomFieldValue::query()
                    ->where('custom_field_id', $field->id)
                    ->where('model_type', User::class)
                    ->where('model_id', $user->id)
                    ->delete();

                continue;
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'model_type' => User::class,
                    'model_id' => $user->id,
                ],
                ['value' => is_bool($raw) ? ($raw ? '1' : '0') : (string) $raw],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeFieldData(array $data): array
    {
        $type = CustomFieldType::from($data['type']);
        $label = trim((string) $data['label']);
        $name = filled($data['name'] ?? null)
            ? Str::snake((string) $data['name'])
            : Str::snake($label);

        $options = null;
        if ($type->requiresOptions()) {
            $options = collect($data['options'] ?? [])
                ->map(fn ($option) => trim((string) $option))
                ->filter()
                ->values()
                ->all();
        }

        return [
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'options' => $options,
            'placeholder' => $data['placeholder'] ?? null,
            'help_text' => $data['help_text'] ?? null,
            'applies_to' => $data['applies_to'] ?? 'both',
            'is_required' => (bool) ($data['is_required'] ?? false),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ];
    }
}
