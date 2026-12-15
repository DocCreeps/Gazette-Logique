<?php

declare(strict_types=1);

namespace Application\Sudoku\UseCases;

use Application\Sudoku\DTOs\SudokuHintDTO;
use Domain\Sudoku\Services\HumanHintFinder;
use Domain\Sudoku\ValueObjects\Coordinate;
use Domain\Sudoku\ValueObjects\SudokuGrid;
use InvalidArgumentException;

/**
 * Finds the next logical step with explanation for a partial Sudoku board.
 */
final class GetSudokuHint
{
    public function __construct(
        private readonly HumanHintFinder $hintFinder,
    ) {}

    public function execute(string $gridString): ?SudokuHintDTO
    {
        try {
            $grid = SudokuGrid::fromString($gridString);
        } catch (InvalidArgumentException) {
            return null;
        }

        $hint = $this->hintFinder->findHint($grid);

        if ($hint === null) {
            return null;
        }

        return new SudokuHintDTO(
            row: $hint->coordinate->row,
            col: $hint->coordinate->col,
            index: $hint->coordinate->toIndex(),
            digit: $hint->digit,
            technique: $hint->technique->value,
            techniqueLabel: $hint->technique->label(),
            explanation: $hint->explanation,
            highlightIndices: array_map(
                static fn (Coordinate $coord): int => $coord->toIndex(),
                $hint->highlightCoordinates,
            ),
        );
    }
}
