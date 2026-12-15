<?php

declare(strict_types=1);

namespace Domain\Sudoku\ValueObjects;

use Domain\Shared\ValueObjects\Difficulty;

/**
 * Immutable output of the Sudoku puzzle generator.
 */
final readonly class GeneratedSudoku
{
    public function __construct(
        public SudokuGrid $puzzle,
        public SudokuGrid $solution,
        public Difficulty $difficulty,
        public int $cluesCount,
        /** Permanent grid number when the grid is reproducible from it (see GridReference). */
        public ?int $number = null,
    ) {}
}
