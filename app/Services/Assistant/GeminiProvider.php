<?php

namespace App\Services\Assistant;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiProvider implements AiProvider
{
    public function generate(string $systemPrompt, array $messages): string
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-2.0-flash');

        if ($apiKey === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $contents = [];
        foreach ($messages as $message) {
            $role = ($message['role'] ?? '') === 'assistant' ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [
                    ['text' => (string) ($message['content'] ?? '')],
                ],
            ];
        }

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode($model)
        );

        try {
            $response = Http::connectTimeout((float) config('services.gemini.connect_timeout', 5))
                ->timeout((float) config('services.gemini.timeout', 30))
                ->acceptJson()
                ->asJson()
                ->withQueryParameters(['key' => $apiKey])
                ->retry([200, 500, 1000], 0, function (\Throwable $exception): bool {
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException
                            && ($exception->response?->serverError() || $exception->response?->status() === 429));
                })
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $systemPrompt],
                        ],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'maxOutputTokens' => 1024,
                    ],
                ])
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();

            if ($status === 429) {
                throw new RuntimeException('The AI assistant is busy right now. Please try again in a moment.', 429, $exception);
            }

            throw new RuntimeException('The AI assistant could not generate a reply right now.', previous: $exception);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The AI assistant is temporarily unreachable. Please try again shortly.', previous: $exception);
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('The AI assistant returned an empty response.');
        }

        return trim($text);
    }
}
