<?php

declare(strict_types=1);

namespace Domain\Binairo\Services;

use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\BinairoSolveResult;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;
use Domain\Shared\Exceptions\SolverBudgetExceeded;

/**
 * Constraint-propagation + MRV backtracking solver for NxN Binairo boards.
 */
final class BinairoSolver
{
    public const int DEFAULT_MAX_NODES = 250_000;

    /**
     * Limits for grids typed in by a visitor (see solveUserGrid). A node costs about 0.13 ms on a sparse 12×12 grid:
     * the default budget can burn 8 s there, while the hardest generated grids (12×12 expert) need about 7,000 nodes
     * and 0.8 s. Per-call limits only: generation keeps the default budget, so numbered grids and their permanent
     * links do not change.
     */
    public const int USER_MAX_NODES = 15_000;

    public const float USER_TIME_LIMIT_SECONDS = 2.0;

    private int $budget = 0;

    private ?float $deadline = null;

    public function __construct(
        private readonly BinairoRules $rules = new BinairoRules,
        private readonly int $maxNodes = self::DEFAULT_MAX_NODES,
    ) {}

    /** Solves a grid supplied by a visitor within the stricter USER_* limits. */
    public function solveUserGrid(BinairoGrid $grid): BinairoSolveResult
    {
        return $this->solve($grid, self::USER_MAX_NODES, microtime(true) + self::USER_TIME_LIMIT_SECONDS);
    }

    /**
     * @param  int|null  $maxNodes  lowers (never raises) the node budget of this call
     * @param  float|null  $deadline  microtime(true) after which the search is abandoned as too complex
     */
    public function solve(BinairoGrid $grid, ?int $maxNodes = null, ?float $deadline = null): BinairoSolveResult
    {
        if ($this->rules->hasConflicts($grid)) {
            return new BinairoSolveResult(BinairoSolveStatus::Unsolvable, null, 0);
        }

        $cells = $grid->toFlatArray();
        $firstSolution = null;
        $count = 0;

        $this->budget = $maxNodes === null ? $this->maxNodes : min($this->maxNodes, $maxNodes);
        $this->deadline = $deadline;

        try {
            $this->search($cells, $grid->size, 2, false, $count, $firstSolution);
        } catch (SolverBudgetExceeded) {
            return new BinairoSolveResult(BinairoSolveStatus::TooComplex, null, 0);
        }

        if ($count === 0) {
            return new BinairoSolveResult(BinairoSolveStatus::Unsolvable, null, 0);
        }

        $solutionGrid = BinairoGrid::fromFlatArray($firstSolution, $grid->size);
        $status = $count === 1 ? BinairoSolveStatus::Unique : BinairoSolveStatus::Multiple;

        return new BinairoSolveResult($status, $solutionGrid, $count);
    }

    public function hasUniqueSolution(BinairoGrid $grid): bool
    {
        return $this->solve($grid)->status === BinairoSolveStatus::Unique;
    }

    /**
     * @param  list<int>  $cells
     * @param  list<int>|null  $firstSolution
     */
    private function search(
        array $cells,
        BinairoSize $size,
        int $limit,
        bool $randomize,
        int &$count,
        ?array &$firstSolution,
    ): void {
        if ($count >= $limit) {
            return;
        }

        if (--$this->budget < 0 || ($this->deadline !== null && ($this->budget & 15) === 0 && microtime(true) > $this->deadline)) {
            throw new SolverBudgetExceeded;
        }

        if (! $this->propagate($cells, $size)) {
            return;
        }

        $bestIdx = $this->pickBranchCell($cells, $size);
        if ($bestIdx === -1) {
            $count++;
            if ($firstSolution === null) {
                $firstSolution = $cells;
            }

            return;
        }

        $candidates = [0, 1];
        if ($randomize && random_int(0, 1) === 1) {
            $candidates = [1, 0];
        }

        foreach ($candidates as $digit) {
            $next = $cells;
            $next[$bestIdx] = $digit;
            $this->search($next, $size, $limit, $randomize, $count, $firstSolution);

            if ($count >= $limit) {
                return;
            }
        }
    }

    /**
     * Applies deterministic Binairo deductions until fixpoint or contradiction.
     *
     * @param  list<int>  $cells
     */
    private function propagate(array &$cells, BinairoSize $size): bool
    {
        $n = $size->value;
        $half = $size->half();

        do {
            $changed = false;
            $completedRows = [];
            $completedCols = [];

            for ($line = 0; $line < $n; $line++) {
                if (! $this->propagateLine($cells, $line, $n, $half, true, $completedRows, $changed)) {
                    return false;
                }
                if (! $this->propagateLine($cells, $line, $n, $half, false, $completedCols, $changed)) {
                    return false;
                }
            }
        } while ($changed);

        return true;
    }

    /**
     * @param  list<int>  $cells
     * @param  array<string, true>  $completedLines
     */
    private function propagateLine(
        array &$cells,
        int $line,
        int $n,
        int $half,
        bool $isRow,
        array &$completedLines,
        bool &$changed,
    ): bool {
        $zeros = 0;
        $ones = 0;
        $emptyPositions = [];

        for ($i = 0; $i < $n; $i++) {
            $idx = $isRow ? ($line * $n + $i) : ($i * $n + $line);
            $val = $cells[$idx];

            if ($val === 0) {
                $zeros++;
            } elseif ($val === 1) {
                $ones++;
            } else {
                $emptyPositions[] = [$i, $idx];
            }
        }

        if ($zeros > $half || $ones > $half) {
            return false;
        }

        // Rule: triplet prevention (XX_, _XX, X_X)
        foreach ($emptyPositions as [$pos, $idx]) {
            $forced = $this->rules->forcedByNeighbors($cells, $line, $pos, $n, $isRow);
            if ($forced === -2) {
                return false;
            }
            if ($forced !== BinairoGrid::EMPTY) {
                $cells[$idx] = $forced;
                if ($forced === 0) {
                    $zeros++;
                } else {
                    $ones++;
                }
                $changed = true;
            }
        }

        if ($zeros > $half || $ones > $half) {
            return false;
        }

        // Rule: quota completion
        if ($zeros === $half || $ones === $half) {
            $fillDigit = $zeros === $half ? 1 : 0;
            for ($i = 0; $i < $n; $i++) {
                $idx = $isRow ? ($line * $n + $i) : ($i * $n + $line);
                if ($cells[$idx] === BinairoGrid::EMPTY) {
                    $cells[$idx] = $fillDigit;
                    if ($fillDigit === 0) {
                        $zeros++;
                    } else {
                        $ones++;
                    }
                    $changed = true;
                }
            }
        }

        // Re-validate triplets, counts, and uniqueness on the line
        $signature = '';
        $emptyIndices = [];

        for ($i = 0; $i < $n; $i++) {
            $idx = $isRow ? ($line * $n + $i) : ($i * $n + $line);
            $val = $cells[$idx];

            if ($val === BinairoGrid::EMPTY) {
                $emptyIndices[] = $idx;
                $signature .= '.';
            } else {
                $signature .= (string) $val;
            }

            if ($i >= 2 && $val !== BinairoGrid::EMPTY) {
                $prev1 = $cells[$isRow ? ($line * $n + $i - 1) : (($i - 1) * $n + $line)];
                $prev2 = $cells[$isRow ? ($line * $n + $i - 2) : (($i - 2) * $n + $line)];
                if ($val === $prev1 && $val === $prev2) {
                    return false;
                }
            }
        }

        if ($emptyIndices === []) {
            if (isset($completedLines[$signature])) {
                return false;
            }
            $completedLines[$signature] = true;
        } elseif (count($emptyIndices) === 2 && $zeros === $half - 1 && $ones === $half - 1) {
            // Uniqueness lookahead: if one of the 2 remaining permutations duplicates an existing line, force the other.
            $firstSig = $this->rules->fillTwoEmpty($signature, '0', '1');
            $secondSig = $this->rules->fillTwoEmpty($signature, '1', '0');

            $firstBad = isset($completedLines[$firstSig]);
            $secondBad = isset($completedLines[$secondSig]);

            if ($firstBad && $secondBad) {
                return false;
            }
            if ($firstBad) {
                $cells[$emptyIndices[0]] = 1;
                $cells[$emptyIndices[1]] = 0;
                $changed = true;
            } elseif ($secondBad) {
                $cells[$emptyIndices[0]] = 0;
                $cells[$emptyIndices[1]] = 1;
                $changed = true;
            }
        }

        return true;
    }

    /**
     * Picks an empty cell from the most constrained row/column (fewest remaining blanks).
     *
     * @param  list<int>  $cells
     */
    private function pickBranchCell(array $cells, BinairoSize $size): int
    {
        $n = $size->value;
        $bestIdx = -1;
        $bestEmptyCount = $n + 1;

        for ($r = 0; $r < $n; $r++) {
            $emptyInRow = [];
            for ($c = 0; $c < $n; $c++) {
                $idx = $r * $n + $c;
                if ($cells[$idx] === BinairoGrid::EMPTY) {
                    $emptyInRow[] = $idx;
                }
            }

            if ($emptyInRow !== [] && count($emptyInRow) < $bestEmptyCount) {
                $bestEmptyCount = count($emptyInRow);
                $bestIdx = $emptyInRow[0];
            }
        }

        return $bestIdx;
    }
}
