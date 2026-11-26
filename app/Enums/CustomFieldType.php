<?php

namespace App\Enums;

enum CustomFieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Phone = 'phone';
    case Textarea = 'textarea';
    case File = 'file';
    case Checkbox = 'checkbox';
    case Radio = 'radio';
    case Dropdown = 'dropdown';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Email => 'Email',
            self::Phone => 'Phone',
            self::Textarea => 'Textarea',
            self::File => 'File upload',
            self::Checkbox => 'Checkbox',
            self::Radio => 'Radio',
            self::Dropdown => 'Dropdown',
        };
    }

    public function requiresOptions(): bool
    {
        return in_array($this, [self::Radio, self::Dropdown], true);
    }
}
