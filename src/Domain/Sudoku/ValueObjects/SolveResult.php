<?php

declare(strict_types=1);

namespace Domain\Sudoku\ValueObjects;

/**
 * Immutable result returned by the Sudoku solver.
 */
final readonly class SolveResult
{
    public function __construct(
        public SolveStatus $status,
        public ?SudokuGrid $solution,
        public int $solutionsFound,
    ) {}
}
