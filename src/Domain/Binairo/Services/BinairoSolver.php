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

    /** Stricter per-request limits apply to grids submitted by visitors. */
    public const int USER_MAX_NODES = 15_000;

    public const float USER_TIME_LIMIT_SECONDS = 2.0;

    private ?BinairoSize $size = null;

    /** @var list<int> */
    private array $patterns = [];

    /** @var array<int, array{int, int}> */
    private array $deductions = [];

    /** @var array<int, int> */
    private array $positions = [];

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

        $n = $grid->size->value;
        $this->prepareLines($grid->size);
        // Indices 0..n-1 are rows, n..2n-1 are columns. A set bit fixes that digit.
        $zeros = $ones = array_fill(0, 2 * $n, 0);
        foreach ($grid->toFlatArray() as $index => $digit) {
            if ($digit === BinairoGrid::EMPTY) {
                continue;
            }

            $row = intdiv($index, $n);
            $column = $index % $n;
            if ($digit === 0) {
                $zeros[$row] |= 1 << $column;
                $zeros[$n + $column] |= 1 << $row;
            } else {
                $ones[$row] |= 1 << $column;
                $ones[$n + $column] |= 1 << $row;
            }
        }

        $this->budget = $maxNodes === null ? $this->maxNodes : min($this->maxNodes, $maxNodes);
        $this->deadline = $deadline;
        $solutions = [];

        try {
            $this->search($zeros, $ones, $n, $solutions);
        } catch (SolverBudgetExceeded) {
            return new BinairoSolveResult(BinairoSolveStatus::TooComplex, null, 0);
        }

        if ($solutions === []) {
            return new BinairoSolveResult(BinairoSolveStatus::Unsolvable, null, 0);
        }

        $lines = $this->rules->validLines($grid->size);
        $cells = [];
        foreach ($solutions[0] as $mask) {
            array_push($cells, ...$lines[$mask]);
        }
        $status = count($solutions) === 1 ? BinairoSolveStatus::Unique : BinairoSolveStatus::Multiple;

        return new BinairoSolveResult($status, BinairoGrid::fromFlatArray($cells, $grid->size), count($solutions));
    }

    public function hasUniqueSolution(BinairoGrid $grid, ?float $deadline = null): bool
    {
        return $this->solve($grid, deadline: $deadline)->status === BinairoSolveStatus::Unique;
    }

    private function prepareLines(BinairoSize $size): void
    {
        if ($this->size === $size) {
            return;
        }

        $this->size = $size;
        $this->patterns = array_keys($this->rules->validLines($size));
        $this->deductions = [];
        $this->positions = [];
        for ($i = 0; $i < $size->value; $i++) {
            $this->positions[1 << $i] = $i;
        }
    }

    /**
     * Intersect every legal completion of a partial line. Digits common to all completions
     * are forced. Overlapping zero and one masks signal that there is no completion.
     * Cache these deductions across the successive clue removals made by the generator.
     *
     * @return array{int, int}
     */
    private function deductions(int $zeros, int $ones, int $n): array
    {
        $key = ($zeros << $n) | $ones;
        if (isset($this->deductions[$key])) {
            return $this->deductions[$key];
        }

        $full = (1 << $n) - 1;
        $forcedZeros = $forcedOnes = $full;
        foreach ($this->patterns as $pattern) {
            if (($pattern & $zeros) !== 0 || ($pattern & $ones) !== $ones) {
                continue;
            }
            $forcedZeros &= ~$pattern;
            $forcedOnes &= $pattern;
            if ($forcedZeros === $zeros && $forcedOnes === $ones) {
                break;
            }
        }

        if (count($this->deductions) >= 16384) {
            $this->deductions = [];
        }

        return $this->deductions[$key] = [$forcedZeros, $forcedOnes];
    }

    /**
     * @param  array<int, int>  $zeros
     * @param  array<int, int>  $ones
     * @param  list<array<int, int>>  $solutions
     */
    private function search(array $zeros, array $ones, int $n, array &$solutions): void
    {
        if (--$this->budget < 0 || ($this->deadline !== null && microtime(true) >= $this->deadline)) {
            throw new SolverBudgetExceeded;
        }

        $full = (1 << $n) - 1;
        do {
            $changed = false;
            $completed = [[], []];
            $bestCount = $n + 1;
            $branch = null;

            for ($line = 0; $line < 2 * $n; $line++) {
                $axis = $line < $n ? 0 : 1;
                [$zero, $one] = $this->deductions($zeros[$line], $ones[$line], $n);
                if (($zero & $one) !== 0) {
                    return;
                }

                $empty = $full ^ ($zero | $one);
                if ($empty === 0) {
                    if (isset($completed[$axis][$one])) {
                        return;
                    }
                    $completed[$axis][$one] = true;
                } else {
                    $count = substr_count(decbin($empty), '1');
                    if ($count < $bestCount) {
                        $bestCount = $count;
                        $branch = [$line, $this->positions[$empty & -$empty]];
                    }
                }

                // Mirror newly fixed digits into the perpendicular lines.
                $added = ($zero ^ $zeros[$line]) | ($one ^ $ones[$line]);
                if ($added === 0) {
                    continue;
                }
                $changed = true;
                $zeros[$line] = $zero;
                $ones[$line] = $one;
                $crossBit = 1 << ($line % $n);
                while ($added !== 0) {
                    $bit = $added & -$added;
                    $cross = ($axis === 0 ? $n : 0) + $this->positions[$bit];
                    if (($zero & $bit) !== 0) {
                        $zeros[$cross] |= $crossBit;
                    } else {
                        $ones[$cross] |= $crossBit;
                    }
                    $added ^= $bit;
                }
            }
        } while ($changed);

        if ($branch === null) {
            $solutions[] = array_slice($ones, 0, $n);

            return;
        }

        [$line, $position] = $branch;
        $cross = ($line < $n ? $n : 0) + $position;
        $nextZeros = $zeros;
        $nextZeros[$line] |= 1 << $position;
        $nextZeros[$cross] |= 1 << ($line % $n);
        $this->search($nextZeros, $ones, $n, $solutions);
        if (count($solutions) < 2) {
            $ones[$line] |= 1 << $position;
            $ones[$cross] |= 1 << ($line % $n);
            $this->search($zeros, $ones, $n, $solutions);
        }
    }
}
