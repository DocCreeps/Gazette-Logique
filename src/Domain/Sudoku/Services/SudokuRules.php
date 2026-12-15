<?php

declare(strict_types=1);

namespace Domain\Sudoku\Services;

use Domain\Sudoku\ValueObjects\Coordinate;
use Domain\Sudoku\ValueObjects\SudokuGrid;

/**
 * Pure Sudoku rule evaluation: conflict detection, candidate computation, and completion checks.
 */
final class SudokuRules
{
    /**
     * Returns sorted 0-based cell indices (0..80) that participate in a duplicate conflict.
     *
     * @return list<int>
     */
    public function conflictsFor(SudokuGrid $grid): array
    {
        $conflicting = [];

        for ($i = 0; $i < 9; $i++) {
            $this->collectUnitConflicts($grid, Coordinate::rowCoordinates($i), $conflicting);
            $this->collectUnitConflicts($grid, Coordinate::colCoordinates($i), $conflicting);
            $this->collectUnitConflicts($grid, Coordinate::boxCoordinates($i), $conflicting);
        }

        $indices = array_keys($conflicting);
        sort($indices);

        return $indices;
    }

    public function hasConflicts(SudokuGrid $grid): bool
    {
        return $this->conflictsFor($grid) !== [];
    }

    /**
     * @return list<int>
     */
    public function candidatesFor(SudokuGrid $grid, Coordinate $coord): array
    {
        if ($grid->get($coord) !== 0) {
            return [];
        }

        $used = [];
        foreach ($grid->peers($coord) as $peer) {
            $value = $grid->get($peer);
            if ($value !== 0) {
                $used[$value] = true;
            }
        }

        $candidates = [];
        for ($digit = 1; $digit <= 9; $digit++) {
            if (! isset($used[$digit])) {
                $candidates[] = $digit;
            }
        }

        return $candidates;
    }

    public function isSolved(SudokuGrid $grid): bool
    {
        return $grid->isComplete() && ! $this->hasConflicts($grid);
    }

    /**
     * @param  list<Coordinate>  $unit
     * @param  array<int, true>  $conflicting
     */
    private function collectUnitConflicts(SudokuGrid $grid, array $unit, array &$conflicting): void
    {
        $seen = [];

        foreach ($unit as $coord) {
            $value = $grid->get($coord);
            if ($value === 0) {
                continue;
            }

            if (isset($seen[$value])) {
                $conflicting[$seen[$value]] = true;
                $conflicting[$coord->toIndex()] = true;
            } else {
                $seen[$value] = $coord->toIndex();
            }
        }
    }
}
