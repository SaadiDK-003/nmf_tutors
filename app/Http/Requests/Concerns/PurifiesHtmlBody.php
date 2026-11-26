<?php

namespace App\Http\Requests\Concerns;

trait PurifiesHtmlBody
{
    protected function purifyBodyField(string $field = 'body'): void
    {
        if (! $this->exists($field)) {
            return;
        }

        $value = $this->input($field);

        if (! is_string($value) || $value === '') {
            return;
        }

        $this->merge([
            $field => clean($value),
        ]);
    }
}
