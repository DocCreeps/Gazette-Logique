<?php

declare(strict_types=1);

namespace Application\Sudoku\UseCases;

use Application\Sudoku\DTOs\SolveSudokuResultDTO;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;
use InvalidArgumentException;

/**
 * Solves a user-provided Sudoku board and reports uniqueness or conflicts.
 */
final class SolveSudokuPuzzle
{
    public function __construct(
        private readonly SudokuRules $rules,
        private readonly SudokuSolver $solver,
    ) {}

    public function execute(string $gridString): SolveSudokuResultDTO
    {
        try {
            $grid = SudokuGrid::fromString($gridString);
        } catch (InvalidArgumentException) {
            return new SolveSudokuResultDTO(
                status: SolveStatus::Unsolvable->value,
                statusLabel: 'Format de grille invalide : 81 cases (chiffres 0-9 ou « . ») sont attendues.',
                solution: null,
                conflicts: [],
            );
        }

        $conflicts = $this->rules->conflictsFor($grid);

        if ($conflicts !== []) {
            return new SolveSudokuResultDTO(
                status: SolveStatus::Unsolvable->value,
                statusLabel: 'La grille contient des doublons invalides.',
                solution: null,
                conflicts: $conflicts,
            );
        }

        $result = $this->solver->solveUserGrid($grid);

        return new SolveSudokuResultDTO(
            status: $result->status->value,
            statusLabel: $result->status->label(),
            solution: $result->solution?->toString(),
            conflicts: [],
        );
    }
}
