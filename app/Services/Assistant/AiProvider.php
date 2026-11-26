<?php

namespace App\Services\Assistant;

interface AiProvider
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function generate(string $systemPrompt, array $messages): string;
}
