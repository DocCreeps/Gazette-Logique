<?php

declare(strict_types=1);

namespace Infrastructure\Sudoku\Repositories;

use Domain\Shared\ValueObjects\Difficulty;
use Domain\Sudoku\Repositories\SudokuPuzzleRepository;
use Domain\Sudoku\Services\SudokuPuzzleLibrary;
use Domain\Sudoku\ValueObjects\GeneratedSudoku;

/**
 * Sudoku grids come straight from the SudokuPuzzleLibrary: computed from their number, never stored.
 */
final class LibrarySudokuPuzzleRepository implements SudokuPuzzleRepository
{
    public function __construct(private readonly SudokuPuzzleLibrary $library) {}

    public function findRandomByDifficulty(Difficulty $difficulty): GeneratedSudoku
    {
        return $this->library->random($difficulty);
    }

    public function findByNumber(Difficulty $difficulty, int $number): GeneratedSudoku
    {
        return $this->library->forNumber($difficulty, $number);
    }
}
