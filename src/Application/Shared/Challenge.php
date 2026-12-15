<?php

declare(strict_types=1);

namespace Application\Shared;

use Domain\Shared\ValueObjects\Difficulty;

/**
 * "Beat my result" challenge carried by a shared grid link: ?defi=<seconds>-<errors>-<hints>[-<difficulty>].
 * Parsing is strict: anything malformed is ignored rather than trusted.
 */
final class Challenge
{
    /**
     * @return array{seconds: int, errors: int, hints: int, difficulty: string, difficultyLabel: string}|null
     */
    public static function parse(string $raw): ?array
    {
        if (preg_match('/^(\d{1,5})-(\d{1,3})-(\d{1,2})(?:-(easy|medium|hard|expert|custom))?\z/', $raw, $m) !== 1) {
            return null;
        }

        $difficulty = Difficulty::tryFrom($m[4] ?? '');

        return [
            'seconds' => (int) $m[1],
            'errors' => (int) $m[2],
            'hints' => (int) $m[3],
            'difficulty' => $difficulty === null ? 'custom' : $difficulty->value,
            'difficultyLabel' => $difficulty === null ? 'Personnalisée' : $difficulty->label(),
        ];
    }

    /** @param array{seconds: int, errors: int, hints: int} $challenge */
    public static function describe(array $challenge): string
    {
        return sprintf(
            '%02d:%02d · %d %s · %d %s',
            intdiv($challenge['seconds'], 60),
            $challenge['seconds'] % 60,
            $challenge['errors'],
            $challenge['errors'] > 1 ? 'erreurs' : 'erreur',
            $challenge['hints'],
            $challenge['hints'] > 1 ? 'indices' : 'indice',
        );
    }
}
