<?php

declare(strict_types=1);

namespace Application\Binairo\UseCases;

use Application\Binairo\DTOs\SolveBinairoResultDTO;
use Domain\Binairo\Services\BinairoRules;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;
use InvalidArgumentException;

/**
 * Solves a user-provided Binairo grid and reports conflicts or multiplicity.
 */
final class SolveBinairoPuzzle
{
    public function __construct(
        private readonly BinairoRules $rules,
        private readonly BinairoSolver $solver,
    ) {}

    public function execute(string $gridString, BinairoSize $size): SolveBinairoResultDTO
    {
        try {
            $grid = BinairoGrid::fromString($gridString, $size);
        } catch (InvalidArgumentException) {
            return new SolveBinairoResultDTO(
                status: BinairoSolveStatus::Unsolvable->value,
                statusLabel: sprintf(
                    'Format de grille invalide : %d cases (« 0 », « 1 » ou « . ») sont attendues.',
                    $size->totalCells(),
                ),
                solution: null,
                conflicts: [],
            );
        }

        $conflicts = $this->rules->conflictsFor($grid);

        if ($conflicts !== []) {
            return new SolveBinairoResultDTO(
                status: BinairoSolveStatus::Unsolvable->value,
                statusLabel: 'La grille ne respecte pas les règles du Binairo.',
                solution: null,
                conflicts: $conflicts,
            );
        }

        $result = $this->solver->solveUserGrid($grid);

        return new SolveBinairoResultDTO(
            status: $result->status->value,
            statusLabel: $result->status->label(),
            solution: $result->solution?->toString(),
            conflicts: [],
        );
    }
}
