<?php

declare(strict_types=1);

namespace Domain\Binairo\Services;

use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;

/**
 * Pure Binairo rule evaluation: triplets, half-count balance, and row/column uniqueness.
 */
final class BinairoRules
{
    /** @var array<int, array<int, list<int>>> */
    private array $lines = [];

    /**
     * Enumerate balanced lines without triplets in the original lexicographic order used by numbered grids.
     * The low bit of each key corresponds to the first cell, for fast row and column checks.
     *
     * @return array<int, list<int>>
     */
    public function validLines(BinairoSize $size): array
    {
        $n = $size->value;
        if (isset($this->lines[$n])) {
            return $this->lines[$n];
        }

        $lines = [];
        for ($i = 0; $i < (1 << $n); $i++) {
            $digits = str_pad(decbin($i), $n, '0', STR_PAD_LEFT);
            if (substr_count($digits, '1') !== $size->half() || str_contains($digits, '000') || str_contains($digits, '111')) {
                continue;
            }
            $lines[bindec(strrev($digits))] = array_map('intval', str_split($digits));
        }

        return $this->lines[$n] = $lines;
    }

    /**
     * Returns sorted 0-based cell indices participating in any rule violation.
     *
     * @return list<int>
     */
    public function conflictsFor(BinairoGrid $grid): array
    {
        $n = $grid->size->value;
        $half = $grid->size->half();
        $cells = $grid->toFlatArray();
        $conflicting = [];

        $completedRows = [];
        $completedCols = [];

        for ($line = 0; $line < $n; $line++) {
            $rowIndices = [];
            $colIndices = [];
            for ($offset = 0; $offset < $n; $offset++) {
                $rowIndices[] = $line * $n + $offset;
                $colIndices[] = $offset * $n + $line;
            }

            $this->collectLineConflicts($cells, $rowIndices, $half, $completedRows, $conflicting);
            $this->collectLineConflicts($cells, $colIndices, $half, $completedCols, $conflicting);
        }

        $indices = array_keys($conflicting);
        sort($indices);

        return $indices;
    }

    public function hasConflicts(BinairoGrid $grid): bool
    {
        return $this->conflictsFor($grid) !== [];
    }

    public function isSolved(BinairoGrid $grid): bool
    {
        return $grid->isComplete() && ! $this->hasConflicts($grid);
    }

    /**
     * Returns -1 if unconstrained, 0 or 1 if forced, or -2 on contradiction.
     *
     * @param  array<int, int>  $cells
     */
    public function forcedByNeighbors(array $cells, int $line, int $pos, int $n, bool $isRow): int
    {
        $mustNotBe0 = false;
        $mustNotBe1 = false;

        $at = static function (int $p) use (&$cells, $line, $n, $isRow): int {
            if ($p < 0 || $p >= $n) {
                return BinairoGrid::EMPTY;
            }

            return $cells[$isRow ? ($line * $n + $p) : ($p * $n + $line)];
        };

        $patterns = [
            [$at($pos - 2), $at($pos - 1)],
            [$at($pos + 1), $at($pos + 2)],
            [$at($pos - 1), $at($pos + 1)],
        ];

        foreach ($patterns as [$a, $b]) {
            if ($a === 0 && $b === 0) {
                $mustNotBe0 = true;
            } elseif ($a === 1 && $b === 1) {
                $mustNotBe1 = true;
            }
        }

        if ($mustNotBe0 && $mustNotBe1) {
            return -2;
        }
        if ($mustNotBe0) {
            return 1;
        }
        if ($mustNotBe1) {
            return 0;
        }

        return BinairoGrid::EMPTY;
    }

    public function fillTwoEmpty(string $signature, string $first, string $second): string
    {
        $pos1 = strpos($signature, '.');
        assert($pos1 !== false);
        $signature[$pos1] = $first;
        $pos2 = strpos($signature, '.');
        assert($pos2 !== false);
        $signature[$pos2] = $second;

        return $signature;
    }

    /**
     * @param  list<int>  $cells
     * @param  list<int>  $lineIndices
     * @param  array<string, list<int>>  $completedLines
     * @param  array<int, true>  $conflicting
     */
    private function collectLineConflicts(
        array $cells,
        array $lineIndices,
        int $half,
        array &$completedLines,
        array &$conflicting,
    ): void {
        $n = count($lineIndices);
        $zeros = [];
        $ones = [];
        $signature = '';
        $isFull = true;

        for ($i = 0; $i < $n; $i++) {
            $idx = $lineIndices[$i];
            $val = $cells[$idx];

            if ($val === 0) {
                $zeros[] = $idx;
                $signature .= '0';
            } elseif ($val === 1) {
                $ones[] = $idx;
                $signature .= '1';
            } else {
                $isFull = false;
            }

            // Check 3 consecutive identical digits
            if ($i >= 2) {
                $a = $cells[$lineIndices[$i - 2]];
                $b = $cells[$lineIndices[$i - 1]];
                if ($val !== BinairoGrid::EMPTY && $val === $a && $val === $b) {
                    $conflicting[$lineIndices[$i - 2]] = true;
                    $conflicting[$lineIndices[$i - 1]] = true;
                    $conflicting[$idx] = true;
                }
            }
        }

        // Check parity overflow (> N/2 of 0 or 1)
        if (count($zeros) > $half) {
            foreach ($zeros as $idx) {
                $conflicting[$idx] = true;
            }
        }
        if (count($ones) > $half) {
            foreach ($ones as $idx) {
                $conflicting[$idx] = true;
            }
        }

        // Check duplicate completed lines
        if ($isFull) {
            if (isset($completedLines[$signature])) {
                foreach ($completedLines[$signature] as $idx) {
                    $conflicting[$idx] = true;
                }
                foreach ($lineIndices as $idx) {
                    $conflicting[$idx] = true;
                }
            } else {
                $completedLines[$signature] = $lineIndices;
            }
        }
    }
}
