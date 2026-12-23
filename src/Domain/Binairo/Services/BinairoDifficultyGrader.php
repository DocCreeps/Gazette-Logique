<?php

declare(strict_types=1);

namespace Domain\Binairo\Services;

use Domain\Binairo\ValueObjects\BinairoDifficultyReport;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Shared\Exceptions\GenerationTimedOut;
use Domain\Shared\ValueObjects\Difficulty;

/**
 * Evaluates true logical difficulty of a Binairo board based on required human techniques.
 */
final class BinairoDifficultyGrader
{
    public function __construct(
        private readonly BinairoRules $rules = new BinairoRules,
    ) {}

    public function isSolvableBasic(BinairoGrid $grid): bool
    {
        if ($this->rules->hasConflicts($grid)) {
            return false;
        }

        $cells = $grid->toFlatArray();
        if (! $this->propagateBasic($cells, $grid->size)) {
            return false;
        }

        return ! in_array(BinairoGrid::EMPTY, $cells, true);
    }

    public function grade(BinairoGrid $grid, ?float $deadline = null): BinairoDifficultyReport
    {
        GenerationTimedOut::check($deadline);
        $cluesCount = $grid->filledCount();

        if ($this->rules->hasConflicts($grid)) {
            return new BinairoDifficultyReport(
                difficulty: Difficulty::Expert,
                solvableBasic: false,
                solvableWithoutGuessing: false,
                lookaheadSteps: 0,
                backtracksNeeded: 0,
                cluesCount: $cluesCount,
            );
        }

        $basicCells = $grid->toFlatArray();
        $basicValid = $this->propagateBasic($basicCells, $grid->size);
        $solvableBasic = $basicValid && ! in_array(BinairoGrid::EMPTY, $basicCells, true);

        if ($solvableBasic) {
            return new BinairoDifficultyReport(
                difficulty: Difficulty::Easy,
                solvableBasic: true,
                solvableWithoutGuessing: true,
                lookaheadSteps: 0,
                backtracksNeeded: 0,
                cluesCount: $cluesCount,
            );
        }

        // Tier 2: Basic + Uniqueness + 1-step line contradiction lookahead (still deterministic, no full branching)
        $intermediateCells = $grid->toFlatArray();
        $lookaheadSteps = 0;
        $intermediateSolved = $this->solveWithLookahead($intermediateCells, $grid->size, $lookaheadSteps, $deadline);

        if ($intermediateSolved) {
            $total = $grid->size->totalCells();
            $clueRatio = $cluesCount / $total;
            $difficulty = ($lookaheadSteps >= 3 || $clueRatio <= 0.34)
                ? Difficulty::Hard
                : Difficulty::Medium;

            return new BinairoDifficultyReport(
                difficulty: $difficulty,
                solvableBasic: false,
                solvableWithoutGuessing: true,
                lookaheadSteps: $lookaheadSteps,
                backtracksNeeded: 0,
                cluesCount: $cluesCount,
            );
        }

        // Tier 3/4: Count search branches needed beyond Tier 1+Uniqueness propagation
        $backtracks = $this->countBranchesNeeded($grid, $deadline);
        $difficulty = $backtracks >= 2 ? Difficulty::Expert : Difficulty::Hard;

        return new BinairoDifficultyReport(
            difficulty: $difficulty,
            solvableBasic: false,
            solvableWithoutGuessing: false,
            lookaheadSteps: $lookaheadSteps,
            backtracksNeeded: $backtracks,
            cluesCount: $cluesCount,
        );
    }

    /**
     * Propagates ONLY basic triplet prevention and line quota completion (Tier 1).
     *
     * @param  array<int, int>  $cells
     */
    private function propagateBasic(array &$cells, BinairoSize $size): bool
    {
        $n = $size->value;
        $half = $size->half();

        do {
            $changed = false;

            for ($line = 0; $line < $n; $line++) {
                foreach ([true, false] as $isRow) {
                    $zeros = 0;
                    $ones = 0;
                    $empties = [];

                    for ($pos = 0; $pos < $n; $pos++) {
                        $idx = $isRow ? ($line * $n + $pos) : ($pos * $n + $line);
                        $val = $cells[$idx];
                        if ($val === 0) {
                            $zeros++;
                        } elseif ($val === 1) {
                            $ones++;
                        } else {
                            $empties[] = [$pos, $idx];
                        }
                    }

                    if ($zeros > $half || $ones > $half) {
                        return false;
                    }

                    foreach ($empties as [$pos, $idx]) {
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

                    if ($zeros === $half || $ones === $half) {
                        $fill = $zeros === $half ? 1 : 0;
                        for ($pos = 0; $pos < $n; $pos++) {
                            $idx = $isRow ? ($line * $n + $pos) : ($pos * $n + $line);
                            if ($cells[$idx] === BinairoGrid::EMPTY) {
                                $cells[$idx] = $fill;
                                $changed = true;
                            }
                        }
                    }

                    if ($this->hasLineTriplet($cells, $line, $n, $isRow)) {
                        return false;
                    }
                }
            }
        } while ($changed);

        return true;
    }

    /**
     * Tier 2: Basic propagation + line uniqueness + 1-step contradiction lookahead.
     *
     * @param  list<int>  $cells
     */
    private function solveWithLookahead(array $cells, BinairoSize $size, int &$lookaheadSteps, ?float $deadline): bool
    {
        $total = $size->totalCells();

        while (true) {
            if (! $this->propagateBasicAndUniqueness($cells, $size)) {
                return false;
            }

            if (! in_array(BinairoGrid::EMPTY, $cells, true)) {
                return true;
            }

            // Try 1-step contradiction on empty cells
            $foundStep = false;
            for ($idx = 0; $idx < $total; $idx++) {
                if ($cells[$idx] !== BinairoGrid::EMPTY) {
                    continue;
                }

                GenerationTimedOut::check($deadline);
                $test0 = $cells;
                $test0[$idx] = 0;
                $ok0 = $this->propagateBasicAndUniqueness($test0, $size);

                $test1 = $cells;
                $test1[$idx] = 1;
                $ok1 = $this->propagateBasicAndUniqueness($test1, $size);

                if (! $ok0 && ! $ok1) {
                    return false;
                }
                if (! $ok0 || ! $ok1) {
                    $cells[$idx] = $ok0 ? 0 : 1;
                    $lookaheadSteps++;
                    $foundStep = true;
                    break;
                }
            }

            if (! $foundStep) {
                return false;
            }
        }
    }

    /**
     * @param  array<int, int>  $cells
     */
    private function propagateBasicAndUniqueness(array &$cells, BinairoSize $size): bool
    {
        $n = $size->value;
        $half = $size->half();

        do {
            $changed = false;
            if (! $this->propagateBasic($cells, $size)) {
                return false;
            }

            foreach ([true, false] as $isRow) {
                $completed = [];
                $nearComplete = [];

                for ($line = 0; $line < $n; $line++) {
                    $sig = '';
                    $emptyIndices = [];
                    $zeros = 0;
                    $ones = 0;

                    for ($pos = 0; $pos < $n; $pos++) {
                        $idx = $isRow ? ($line * $n + $pos) : ($pos * $n + $line);
                        $val = $cells[$idx];
                        if ($val === BinairoGrid::EMPTY) {
                            $emptyIndices[] = $idx;
                            $sig .= '.';
                        } else {
                            $sig .= (string) $val;
                            if ($val === 0) {
                                $zeros++;
                            } else {
                                $ones++;
                            }
                        }
                    }

                    if ($emptyIndices === []) {
                        if (isset($completed[$sig])) {
                            return false;
                        }
                        $completed[$sig] = true;
                    } elseif (count($emptyIndices) === 2 && $zeros === $half - 1 && $ones === $half - 1) {
                        $nearComplete[] = [$sig, $emptyIndices];
                    }
                }

                foreach ($nearComplete as [$sig, $emptyIndices]) {
                    $sig01 = $this->rules->fillTwoEmpty($sig, '0', '1');
                    $sig10 = $this->rules->fillTwoEmpty($sig, '1', '0');

                    $bad01 = isset($completed[$sig01]);
                    $bad10 = isset($completed[$sig10]);

                    if ($bad01 && $bad10) {
                        return false;
                    }
                    if ($bad01) {
                        $cells[$emptyIndices[0]] = 1;
                        $cells[$emptyIndices[1]] = 0;
                        $changed = true;
                    } elseif ($bad10) {
                        $cells[$emptyIndices[0]] = 0;
                        $cells[$emptyIndices[1]] = 1;
                        $changed = true;
                    }
                }
            }
        } while ($changed);

        return true;
    }

    private function countBranchesNeeded(BinairoGrid $grid, ?float $deadline): int
    {
        $cells = $grid->toFlatArray();
        $branches = 0;
        $this->searchCount($cells, $grid->size, $branches, $deadline);

        return $branches;
    }

    /**
     * @param  list<int>  $cells
     */
    private function searchCount(array $cells, BinairoSize $size, int &$branches, ?float $deadline): bool
    {
        GenerationTimedOut::check($deadline);
        if (! $this->propagateBasicAndUniqueness($cells, $size)) {
            return false;
        }

        $n = $size->value;
        $bestIdx = -1;
        $bestEmpty = $n + 1;

        for ($r = 0; $r < $n; $r++) {
            $rowEmpties = [];
            for ($c = 0; $c < $n; $c++) {
                $idx = $r * $n + $c;
                if ($cells[$idx] === BinairoGrid::EMPTY) {
                    $rowEmpties[] = $idx;
                }
            }
            if ($rowEmpties !== [] && count($rowEmpties) < $bestEmpty) {
                $bestEmpty = count($rowEmpties);
                $bestIdx = $rowEmpties[0];
            }
        }

        if ($bestIdx === -1) {
            return true;
        }

        $branches++;
        foreach ([0, 1] as $digit) {
            $next = $cells;
            $next[$bestIdx] = $digit;
            if ($this->searchCount($next, $size, $branches, $deadline)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, int>  $cells
     */
    private function hasLineTriplet(array $cells, int $line, int $n, bool $isRow): bool
    {
        for ($pos = 2; $pos < $n; $pos++) {
            $a = $cells[$isRow ? ($line * $n + $pos - 2) : (($pos - 2) * $n + $line)];
            $b = $cells[$isRow ? ($line * $n + $pos - 1) : (($pos - 1) * $n + $line)];
            $c = $cells[$isRow ? ($line * $n + $pos) : ($pos * $n + $line)];

            if ($c !== BinairoGrid::EMPTY && $a === $c && $b === $c) {
                return true;
            }
        }

        return false;
    }
}
