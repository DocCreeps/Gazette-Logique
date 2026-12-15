<?php

declare(strict_types=1);

namespace Domain\Sudoku\Services;

use Domain\Shared\Exceptions\SolverBudgetExceeded;
use Domain\Shared\Random\Randomizer;
use Domain\Shared\Random\SecureRandomizer;
use Domain\Sudoku\ValueObjects\SolveResult;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;

/**
 * High-speed bitmask solver using constraint propagation and MRV backtracking.
 */
final class SudokuSolver
{
    private const int ALL_DIGITS_MASK = 0b1111111110; // bits 1..9

    /** Search nodes allowed for one user-facing solve; protects the CPU from pathological grids. */
    public const int DEFAULT_MAX_NODES = 250_000;

    /**
     * Limits for grids typed in by a visitor (see solveUserGrid). The hardest published puzzles need about 21,000
     * nodes and 0.2 s (Platinum Blonde), whereas a crafted grid burns the whole default budget: about 1.5 s of CPU.
     * These are per-call limits only: generation keeps the default budget, so numbered grids and their permanent
     * links do not change.
     */
    public const int USER_MAX_NODES = 60_000;

    public const float USER_TIME_LIMIT_SECONDS = 1.0;

    private int $budget = 0;

    private ?float $deadline = null;

    private ?Randomizer $rng = null;

    public function __construct(
        private readonly SudokuRules $rules = new SudokuRules,
        private readonly int $maxNodes = self::DEFAULT_MAX_NODES,
    ) {}

    /** Solves a grid supplied by a visitor within the stricter USER_* limits. */
    public function solveUserGrid(SudokuGrid $grid): SolveResult
    {
        return $this->solve($grid, self::USER_MAX_NODES, microtime(true) + self::USER_TIME_LIMIT_SECONDS);
    }

    /**
     * @param  int|null  $maxNodes  lowers (never raises) the node budget of this call
     * @param  float|null  $deadline  microtime(true) after which the search is abandoned as too complex
     */
    public function solve(SudokuGrid $grid, ?int $maxNodes = null, ?float $deadline = null): SolveResult
    {
        if ($this->rules->hasConflicts($grid)) {
            return new SolveResult(SolveStatus::Unsolvable, null, 0);
        }

        $state = $this->initState($grid);
        if ($state === null) {
            return new SolveResult(SolveStatus::Unsolvable, null, 0);
        }

        [$cells, $rowMask, $colMask, $boxMask] = $state;
        $firstSolution = null;
        $count = 0;

        $this->budget = $maxNodes === null ? $this->maxNodes : min($this->maxNodes, $maxNodes);
        $this->deadline = $deadline;

        try {
            $this->search($cells, $rowMask, $colMask, $boxMask, 2, false, $count, $firstSolution);
        } catch (SolverBudgetExceeded) {
            return new SolveResult(SolveStatus::TooComplex, null, 0);
        }

        if ($count === 0) {
            return new SolveResult(SolveStatus::Unsolvable, null, 0);
        }

        $solutionGrid = $this->cellsToGrid($firstSolution);
        $status = $count === 1 ? SolveStatus::Unique : SolveStatus::Multiple;

        return new SolveResult($status, $solutionGrid, $count);
    }

    public function hasUniqueSolution(SudokuGrid $grid): bool
    {
        return $this->solve($grid)->status === SolveStatus::Unique;
    }

    /**
     * Generates a randomized valid solution from a partial or empty grid.
     */
    public function solveRandom(SudokuGrid $grid, ?Randomizer $rng = null): ?SudokuGrid
    {
        if ($this->rules->hasConflicts($grid)) {
            return null;
        }

        $state = $this->initState($grid);
        if ($state === null) {
            return null;
        }

        [$cells, $rowMask, $colMask, $boxMask] = $state;
        $firstSolution = null;
        $count = 0;

        $this->budget = PHP_INT_MAX;
        $this->deadline = null;
        $this->rng = $rng ?? new SecureRandomizer;

        try {
            $this->search($cells, $rowMask, $colMask, $boxMask, 1, true, $count, $firstSolution);
        } finally {
            $this->rng = null;
        }

        return $firstSolution !== null ? $this->cellsToGrid($firstSolution) : null;
    }

    /**
     * @return array{0: list<int>, 1: list<int>, 2: list<int>, 3: list<int>}|null
     */
    private function initState(SudokuGrid $grid): ?array
    {
        $cells = $grid->toFlatArray();
        $rowMask = array_fill(0, 9, 0);
        $colMask = array_fill(0, 9, 0);
        $boxMask = array_fill(0, 9, 0);

        for ($idx = 0; $idx < 81; $idx++) {
            $digit = $cells[$idx];
            if ($digit === 0) {
                continue;
            }

            $r = intdiv($idx, 9);
            $c = $idx % 9;
            $b = intdiv($r, 3) * 3 + intdiv($c, 3);
            $bit = 1 << $digit;

            if (($rowMask[$r] & $bit) !== 0 || ($colMask[$c] & $bit) !== 0 || ($boxMask[$b] & $bit) !== 0) {
                return null;
            }

            $rowMask[$r] |= $bit;
            $colMask[$c] |= $bit;
            $boxMask[$b] |= $bit;
        }

        return [$cells, $rowMask, $colMask, $boxMask];
    }

    /**
     * @param  list<int>  $cells
     * @param  list<int>  $rowMask
     * @param  list<int>  $colMask
     * @param  list<int>  $boxMask
     * @param  list<int>|null  $firstSolution
     */
    private function search(
        array $cells,
        array $rowMask,
        array $colMask,
        array $boxMask,
        int $limit,
        bool $randomize,
        int &$count,
        ?array &$firstSolution,
    ): void {
        if ($count >= $limit) {
            return;
        }

        if (--$this->budget < 0 || ($this->deadline !== null && ($this->budget & 255) === 0 && microtime(true) > $this->deadline)) {
            throw new SolverBudgetExceeded;
        }

        // Propagate naked singles iteratively to prune branches quickly.
        do {
            $progressed = false;
            $bestIdx = -1;
            $bestMask = 0;
            $bestCount = 10;

            for ($idx = 0; $idx < 81; $idx++) {
                if ($cells[$idx] !== 0) {
                    continue;
                }

                $r = intdiv($idx, 9);
                $c = $idx % 9;
                $b = intdiv($r, 3) * 3 + intdiv($c, 3);
                $candMask = self::ALL_DIGITS_MASK & ~($rowMask[$r] | $colMask[$c] | $boxMask[$b]);
                $numCands = $this->popCount($candMask);

                if ($numCands === 0) {
                    return; // Dead end
                }

                if ($numCands === 1) {
                    $digit = $this->lowestSetDigit($candMask);
                    $cells[$idx] = $digit;
                    $bit = 1 << $digit;
                    $rowMask[$r] |= $bit;
                    $colMask[$c] |= $bit;
                    $boxMask[$b] |= $bit;
                    $progressed = true;
                } elseif ($numCands < $bestCount) {
                    $bestCount = $numCands;
                    $bestIdx = $idx;
                    $bestMask = $candMask;
                }
            }
        } while ($progressed);

        if ($bestIdx === -1) {
            $count++;
            if ($firstSolution === null) {
                $firstSolution = $cells;
            }

            return;
        }

        $digits = $this->maskToDigits($bestMask);
        if ($randomize) {
            $digits = ($this->rng ?? new SecureRandomizer)->shuffle($digits);
        }

        $r = intdiv($bestIdx, 9);
        $c = $bestIdx % 9;
        $b = intdiv($r, 3) * 3 + intdiv($c, 3);

        foreach ($digits as $digit) {
            $bit = 1 << $digit;
            $cells[$bestIdx] = $digit;
            $rowMask[$r] |= $bit;
            $colMask[$c] |= $bit;
            $boxMask[$b] |= $bit;

            $this->search($cells, $rowMask, $colMask, $boxMask, $limit, $randomize, $count, $firstSolution);

            if ($count >= $limit) {
                return;
            }

            $cells[$bestIdx] = 0;
            $rowMask[$r] &= ~$bit;
            $colMask[$c] &= ~$bit;
            $boxMask[$b] &= ~$bit;
        }
    }

    private function popCount(int $mask): int
    {
        $count = 0;
        while ($mask !== 0) {
            $mask &= $mask - 1;
            $count++;
        }

        return $count;
    }

    private function lowestSetDigit(int $mask): int
    {
        for ($d = 1; $d <= 9; $d++) {
            if (($mask & (1 << $d)) !== 0) {
                return $d;
            }
        }

        return 0;
    }

    /**
     * @return list<int>
     */
    private function maskToDigits(int $mask): array
    {
        $digits = [];
        for ($d = 1; $d <= 9; $d++) {
            if (($mask & (1 << $d)) !== 0) {
                $digits[] = $d;
            }
        }

        return $digits;
    }

    /**
     * @param  list<int>  $cells
     */
    private function cellsToGrid(array $cells): SudokuGrid
    {
        return SudokuGrid::fromArray(array_chunk($cells, 9));
    }
}
