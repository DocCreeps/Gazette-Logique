<?php

declare(strict_types=1);

namespace Domain\Shared\ValueObjects;

/**
 * Represents puzzle difficulty tiers shared across logic games.
 */
enum Difficulty: string
{
    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';
    case Expert = 'expert';

    public function label(): string
    {
        return match ($this) {
            self::Easy => 'Facile',
            self::Medium => 'Moyen',
            self::Hard => 'Difficile',
            self::Expert => 'Expert',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Easy => 'Idéal pour s’échauffer avec des déductions directes.',
            self::Medium => 'Demande un repérage méthodique des candidats.',
            self::Hard => 'Nécessite des éliminations croisées avancées.',
            self::Expert => 'Pour les joueurs aguerris en quête de défi.',
        };
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function targetCluesRange(): array
    {
        return match ($this) {
            self::Easy => [38, 44],
            self::Medium => [31, 36],
            self::Hard => [26, 30],
            self::Expert => [21, 25],
        };
    }
}
