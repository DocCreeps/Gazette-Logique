<?php

declare(strict_types=1);

namespace Domain\Versus;

/**
 * Stateless "resume code" that lets a player get back into a room from another device or after clearing cookies.
 * It is an HMAC of (room, player), so nothing needs to be stored and the player can always be shown it again.
 */
final class ResumeCode
{
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function make(string $secret, string $roomCode, string $playerId): string
    {
        $digest = hash_hmac('sha256', strtoupper($roomCode).'|'.$playerId, $secret, true);
        $raw = '';
        for ($i = 0; $i < 8; $i++) {
            $raw .= self::ALPHABET[ord($digest[$i]) % strlen(self::ALPHABET)];
        }

        return substr($raw, 0, 4).'-'.substr($raw, 4);
    }

    public static function matches(string $secret, string $roomCode, string $playerId, string $input): bool
    {
        $normalized = self::normalize($input);

        return $normalized !== null && hash_equals(self::make($secret, $roomCode, $playerId), $normalized);
    }

    /** Accepts "k7m2 9qxa", "K7M2-9QXA"… and returns the canonical "XXXX-XXXX" form, or null when malformed. */
    public static function normalize(string $input): ?string
    {
        $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper($input)) ?? '';

        return strlen($clean) === 8 ? substr($clean, 0, 4).'-'.substr($clean, 4) : null;
    }
}
