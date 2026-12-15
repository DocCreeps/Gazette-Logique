<?php

declare(strict_types=1);

namespace Application\Sudoku\DTOs;

/**
 * Data transfer object describing a playable Sudoku puzzle session.
 */
final readonly class SudokuGameDTO
{
    public function __construct(
        public string $puzzle,
        public string $solution,
        public string $difficulty,
        public string $difficultyLabel,
        public int $cluesCount,
        /** Permanent grid number (reproduces the grid), when it has one. */
        public ?int $number = null,
        /** Short reference such as "hard-48213", usable in /sudoku/grille/{reference}. */
        public ?string $reference = null,
    ) {}
}
