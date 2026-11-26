<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

trait NormalizesEmailInput
{
    protected function normalizeEmailInput(string ...$keys): void
    {
        $merge = [];

        foreach ($keys as $key) {
            if (! $this->has($key) || ! is_string($this->input($key))) {
                continue;
            }

            $merge[$key] = Str::lower(trim($this->input($key)));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }
}
