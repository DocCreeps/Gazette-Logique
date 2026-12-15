<?php

declare(strict_types=1);

namespace Domain\Binairo\ValueObjects;

/**
 * Outcome of solving a Binairo board.
 */
enum BinairoSolveStatus: string
{
    case Unique = 'unique';
    case Multiple = 'multiple';
    case Unsolvable = 'unsolvable';
    case TooComplex = 'too_complex';

    public function label(): string
    {
        return match ($this) {
            self::Unique => 'Solution unique trouvée',
            self::Multiple => 'Plusieurs solutions possibles',
            self::Unsolvable => 'Aucune solution possible',
            self::TooComplex => 'Grille trop complexe à analyser',
        };
    }
}
