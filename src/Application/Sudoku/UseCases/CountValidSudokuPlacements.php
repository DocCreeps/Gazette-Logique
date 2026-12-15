<?php

declare(strict_types=1);

namespace Application\Sudoku\UseCases;

use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\ValueObjects\SudokuGrid;
use InvalidArgumentException;

/** How many cells the player filled without breaking a rule: the currency that unlocks progressive hints. */
final readonly class CountValidSudokuPlacements
{
    public function __construct(private SudokuRules $rules) {}

    public function execute(string $puzzle, string $currentGrid): int
    {
        try {
            $current = SudokuGrid::fromString($currentGrid);
        } catch (InvalidArgumentException) {
            return 0;
        }

        $conflicts = array_flip($this->rules->conflictsFor($current));
        $currentCells = $current->toFlatArray();
        $puzzleCells = str_split(str_pad($puzzle, 81, '0'));
        $count = 0;

        for ($i = 0; $i < 81; $i++) {
            if (($puzzleCells[$i] ?? '0') === '0' && $currentCells[$i] !== 0 && ! isset($conflicts[$i])) {
                $count++;
            }
        }

        return $count;
    }
}
