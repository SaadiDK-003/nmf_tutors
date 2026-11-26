<?php

namespace App\Models;

use App\Enums\CustomFieldType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomField extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'label',
        'type',
        'options',
        'placeholder',
        'help_text',
        'applies_to',
        'is_required',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CustomFieldType::class,
            'options' => 'array',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function values(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    /**
     * @param  Builder<CustomField>  $query
     * @return Builder<CustomField>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<CustomField>  $query
     * @return Builder<CustomField>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<CustomField>  $query
     * @return Builder<CustomField>
     */
    public function scopeForRole(Builder $query, string $role): Builder
    {
        return $query->where(function (Builder $builder) use ($role) {
            $builder->where('applies_to', 'both')
                ->orWhere('applies_to', $role);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'options' => $this->options ?? [],
            'placeholder' => $this->placeholder,
            'help_text' => $this->help_text,
            'applies_to' => $this->applies_to,
            'is_required' => $this->is_required,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];
    }
}
