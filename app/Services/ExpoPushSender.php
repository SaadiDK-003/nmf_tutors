<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushSender
{
    private const ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        $tokens = $user->deviceTokens()->pluck('token')->filter()->values()->all();

        if ($tokens === []) {
            return;
        }

        $messages = array_map(
            fn (string $token): array => [
                'to' => $token,
                'sound' => 'default',
                'title' => $title,
                'body' => $body,
                'data' => $data,
                'channelId' => 'class-alerts',
            ],
            $tokens,
        );

        foreach (array_chunk($messages, 100) as $chunk) {
            $this->dispatchChunk($chunk);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     */
    private function dispatchChunk(array $messages): void
    {
        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(15)
                ->post(self::ENDPOINT, $messages);
        } catch (\Throwable $exception) {
            Log::warning('Expo push request failed.', [
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        if (! $response->successful()) {
            Log::warning('Expo push request returned an error status.', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return;
        }

        /** @var list<array{status?: string, details?: array{error?: string}, message?: string}> $tickets */
        $tickets = $response->json('data') ?? [];

        foreach ($tickets as $index => $ticket) {
            if (($ticket['status'] ?? null) !== 'error') {
                continue;
            }

            $error = $ticket['details']['error'] ?? $ticket['message'] ?? null;
            if ($error !== 'DeviceNotRegistered') {
                continue;
            }

            $token = $messages[$index]['to'] ?? null;
            if (is_string($token) && $token !== '') {
                DeviceToken::query()->where('token', $token)->delete();
            }
        }
    }
}
