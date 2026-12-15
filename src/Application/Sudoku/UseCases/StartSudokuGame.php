<?php

declare(strict_types=1);

namespace Application\Sudoku\UseCases;

use Application\Sudoku\DTOs\SudokuGameDTO;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Sudoku\Repositories\SudokuPuzzleRepository;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\GeneratedSudoku;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;
use InvalidArgumentException;

/**
 * Starts a new Sudoku game from the numbered grid library, or from a custom grid.
 */
final class StartSudokuGame
{
    public function __construct(
        private readonly SudokuPuzzleRepository $repository,
        private readonly SudokuSolver $solver,
        private readonly SudokuRules $rules,
    ) {}

    public function execute(Difficulty $difficulty): SudokuGameDTO
    {
        return $this->toDto($this->repository->findRandomByDifficulty($difficulty));
    }

    /** The grid with this number, always the same one (see SudokuPuzzleLibrary). */
    public function fromNumber(Difficulty $difficulty, int $number): SudokuGameDTO
    {
        return $this->toDto($this->repository->findByNumber($difficulty, $number));
    }

    private function toDto(GeneratedSudoku $puzzle): SudokuGameDTO
    {
        return new SudokuGameDTO(
            puzzle: $puzzle->puzzle->toString(),
            solution: $puzzle->solution->toString(),
            difficulty: $puzzle->difficulty->value,
            difficultyLabel: $puzzle->difficulty->label(),
            cluesCount: $puzzle->cluesCount,
            number: $puzzle->number,
            reference: $puzzle->number === null ? null : GridReference::sudoku($puzzle->difficulty, $puzzle->number)->toString(),
        );
    }

    public function fromCustomGrid(string $gridString): ?SudokuGameDTO
    {
        try {
            $grid = SudokuGrid::fromString($gridString);
        } catch (InvalidArgumentException) {
            return null;
        }

        if ($this->rules->hasConflicts($grid)) {
            return null;
        }

        $result = $this->solver->solveUserGrid($grid);
        if ($result->status !== SolveStatus::Unique || $result->solution === null) {
            return null;
        }

        return new SudokuGameDTO(
            puzzle: $grid->toString(),
            solution: $result->solution->toString(),
            difficulty: 'custom',
            difficultyLabel: 'Personnalisée',
            cluesCount: $grid->filledCount(),
        );
    }
}
