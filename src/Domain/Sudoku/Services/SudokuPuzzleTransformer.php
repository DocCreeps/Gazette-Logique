<?php

declare(strict_types=1);

namespace Domain\Sudoku\Services;

use Domain\Shared\Random\Randomizer;
use Domain\Sudoku\ValueObjects\SudokuGrid;

/**
 * Applies a random symmetry of the Sudoku rules to a puzzle and its solution: relabelling the digits, permuting the
 * three row bands and the rows inside each band, the same for columns, and an optional transposition.
 *
 * Such a transformation keeps the solution unique and the difficulty identical (the same techniques apply, only
 * renamed), and yields about 1.2 trillion different grids per base grid.
 */
final class SudokuPuzzleTransformer
{
    /** @return array{0: SudokuGrid, 1: SudokuGrid} transformed puzzle and solution */
    public function transform(SudokuGrid $puzzle, SudokuGrid $solution, Randomizer $rng): array
    {
        $digits = $rng->shuffle(range(1, 9));
        $digitMap = [0 => 0];
        foreach ($digits as $i => $digit) {
            $digitMap[$i + 1] = $digit;
        }

        $rowOrder = $this->axisOrder($rng);
        $colOrder = $this->axisOrder($rng);
        $transpose = $rng->int(0, 1) === 1;

        return [
            $this->apply($puzzle, $digitMap, $rowOrder, $colOrder, $transpose),
            $this->apply($solution, $digitMap, $rowOrder, $colOrder, $transpose),
        ];
    }

    /** @return list<int> */
    private function axisOrder(Randomizer $rng): array
    {
        $order = [];
        foreach ($rng->shuffle([0, 1, 2]) as $band) {
            foreach ($rng->shuffle([0, 1, 2]) as $offset) {
                $order[] = $band * 3 + $offset;
            }
        }

        return $order;
    }

    /**
     * @param  array<int, int>  $digitMap
     * @param  list<int>  $rowOrder
     * @param  list<int>  $colOrder
     */
    private function apply(SudokuGrid $grid, array $digitMap, array $rowOrder, array $colOrder, bool $transpose): SudokuGrid
    {
        $cells = $grid->toFlatArray();
        $out = [];

        for ($row = 0; $row < 9; $row++) {
            for ($col = 0; $col < 9; $col++) {
                [$sourceRow, $sourceCol] = $transpose ? [$colOrder[$col], $rowOrder[$row]] : [$rowOrder[$row], $colOrder[$col]];
                $out[] = $digitMap[$cells[$sourceRow * 9 + $sourceCol]];
            }
        }

        return SudokuGrid::fromString(implode('', $out));
    }
}
