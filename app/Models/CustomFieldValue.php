<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class CustomFieldValue extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'custom_field_id',
        'model_type',
        'model_id',
        'value',
    ];

    public function field(): BelongsTo
    {
        return $this->belongsTo(CustomField::class, 'custom_field_id');
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    public function displayValue(): ?string
    {
        if ($this->value === null || $this->value === '') {
            return null;
        }

        $field = $this->relationLoaded('field') ? $this->field : $this->field()->first();

        if ($field?->type->value === 'file' && Storage::disk('public')->exists($this->value)) {
            return Storage::disk('public')->url($this->value);
        }

        if ($field?->type->value === 'checkbox') {
            return filter_var($this->value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
        }

        return $this->value;
    }
}
