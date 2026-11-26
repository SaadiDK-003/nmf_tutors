<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class StudentApplicationDuplicate
{
    public static function normalizeName(?string $name): string
    {
        $value = mb_strtolower(trim((string) $name));
        $value = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    public static function namesLikelySame(?string $left, ?string $right): bool
    {
        $a = self::normalizeName($left);
        $b = self::normalizeName($right);

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        $minLength = min(mb_strlen($a), mb_strlen($b));
        if ($minLength >= 4 && (str_contains($a, $b) || str_contains($b, $a))) {
            return true;
        }

        $distance = levenshtein($a, $b);
        $longer = max(mb_strlen($a), mb_strlen($b));

        if ($distance <= 2) {
            return true;
        }

        return $longer > 0 && ($distance / $longer) <= 0.15;
    }

    /**
     * @param  Collection<int, User>  $applications
     * @return array{count: int, same_name: bool, peer_names: list<string>, reason: string}|null
     */
    public static function hintFor(User $application, Collection $applications): ?array
    {
        $digits = PhoneNumber::normalizeDigits($application->parent_whatsapp);

        $whatsappPeers = $digits === null
            ? collect()
            : $applications
                ->filter(function (User $other) use ($application, $digits): bool {
                    if ($other->id === $application->id) {
                        return false;
                    }

                    return PhoneNumber::normalizeDigits($other->parent_whatsapp) === $digits;
                })
                ->values();

        $email = strtolower(trim((string) $application->email));
        $notify = strtolower(trim((string) $application->notification_email));
        $emailPeers = $applications
            ->filter(function (User $other) use ($application, $email, $notify): bool {
                if ($other->id === $application->id) {
                    return false;
                }

                $otherLogin = strtolower(trim((string) $other->email));
                $otherNotify = strtolower(trim((string) $other->notification_email));
                $candidates = array_filter([$email, $notify], fn (string $value): bool => $value !== '');

                foreach ($candidates as $candidate) {
                    if ($candidate === $otherLogin || ($otherNotify !== '' && $candidate === $otherNotify)) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        if ($whatsappPeers->isNotEmpty()) {
            $sameName = $whatsappPeers->contains(
                fn (User $peer) => self::namesLikelySame($application->name, $peer->name)
            );

            return [
                'count' => $whatsappPeers->count(),
                'same_name' => $sameName,
                'peer_names' => $whatsappPeers->pluck('name')->filter()->values()->all(),
                'reason' => 'parent_whatsapp',
            ];
        }

        if ($emailPeers->isNotEmpty()) {
            $sameName = $emailPeers->contains(
                fn (User $peer) => self::namesLikelySame($application->name, $peer->name)
            );

            return [
                'count' => $emailPeers->count(),
                'same_name' => $sameName,
                'peer_names' => $emailPeers->pluck('name')->filter()->values()->all(),
                'reason' => 'email',
            ];
        }

        return null;
    }
}
