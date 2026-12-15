<?php

declare(strict_types=1);

namespace Domain\Sudoku\Repositories;

use Domain\Shared\ValueObjects\Difficulty;
use Domain\Sudoku\ValueObjects\GeneratedSudoku;

/**
 * Source of Sudoku puzzles. Grids are numbered and reproducible from their number (see SudokuPuzzleLibrary).
 */
interface SudokuPuzzleRepository
{
    public function findRandomByDifficulty(Difficulty $difficulty): GeneratedSudoku;

    public function findByNumber(Difficulty $difficulty, int $number): GeneratedSudoku;
}
