<?php

declare(strict_types=1);

namespace Domain\Binairo\Services;

use Domain\Binairo\ValueObjects\BinairoCoordinate;
use Domain\Binairo\ValueObjects\BinairoDifficultyReport;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\GeneratedBinairo;
use Domain\Shared\Exceptions\GenerationTimedOut;
use Domain\Shared\Random\Randomizer;
use Domain\Shared\Random\SecureRandomizer;
use Domain\Shared\ValueObjects\Difficulty;

/**
 * Generates uniquely solvable NxN Binairo puzzles calibrated to real logical difficulty tiers.
 */
final class BinairoGenerator
{
    /** @var array<int, list<list<int>>> */
    private array $validRowsCache = [];

    public function __construct(
        private readonly BinairoRules $rules = new BinairoRules,
        private readonly BinairoSolver $solver = new BinairoSolver,
        private readonly BinairoDifficultyGrader $grader = new BinairoDifficultyGrader,
    ) {}

    /**
     * Pass a SeededRandomizer to make the result reproducible.
     *
     * @param  float|null  $deadline  microtime(true) after which no new attempt starts
     *
     * @throws GenerationTimedOut when the deadline passes before the generation completes
     */
    public function generate(BinairoSize $size, Difficulty $difficulty, ?Randomizer $rng = null, ?float $deadline = null): GeneratedBinairo
    {
        $rng ??= new SecureRandomizer;
        $maxAttempts = match ($difficulty) {
            Difficulty::Easy => 3,
            Difficulty::Medium => 6,
            Difficulty::Hard => 8,
            Difficulty::Expert => $size->value <= 8 ? 12 : 8,
        };

        $bestCandidate = null;
        $bestScore = PHP_INT_MIN;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            if ($deadline !== null && microtime(true) > $deadline) {
                throw new GenerationTimedOut;
            }

            $candidate = $this->attemptGenerate($size, $difficulty, $rng);
            $report = $this->grader->grade($candidate->puzzle);
            $score = $this->scoreCandidate($candidate, $report, $difficulty);

            if ($bestCandidate === null || $score > $bestScore) {
                $bestScore = $score;
                $bestCandidate = $candidate;
            }

            if ($this->isIdealMatch($report, $difficulty)) {
                return $candidate;
            }
        }

        return $bestCandidate;
    }

    private function attemptGenerate(BinairoSize $size, Difficulty $difficulty, Randomizer $rng): GeneratedBinairo
    {
        [$minClues, $maxClues] = $size->targetCluesRange($difficulty);
        $targetClues = $rng->int($minClues, $maxClues);

        $solution = $this->generateFullBoard($size, $rng);
        $puzzle = $solution;
        $total = $size->totalCells();
        $filled = $total;

        // Build removal order: for Medium/Hard/Expert, prioritize breaking immediate pairs/sandwiches first.
        $pairIndices = $this->orderedPairIndices($solution, $size, $difficulty !== Difficulty::Easy, $rng);

        foreach ($pairIndices as $index) {
            if ($filled <= $targetClues) {
                break;
            }

            $coordA = BinairoCoordinate::fromIndex($index, $size);
            $coordB = BinairoCoordinate::fromIndex($total - 1 - $index, $size);

            if ($filled - 2 < $targetClues - 1) {
                continue;
            }

            $candidate = $puzzle
                ->withCell($coordA, BinairoGrid::EMPTY)
                ->withCell($coordB, BinairoGrid::EMPTY);

            if ($this->canCarve($candidate, $difficulty)) {
                $puzzle = $candidate;
                $filled -= 2;
            }
        }

        // Fine-tune with single removals when symmetric pairs cannot reach targetClues
        if ($filled > $targetClues) {
            $allIndices = $rng->shuffle(range(0, $total - 1));

            foreach ($allIndices as $index) {
                if ($filled <= $targetClues) {
                    break;
                }

                $coord = BinairoCoordinate::fromIndex($index, $size);
                if ($puzzle->get($coord) === BinairoGrid::EMPTY) {
                    continue;
                }

                $candidate = $puzzle->withCell($coord, BinairoGrid::EMPTY);
                if ($this->canCarve($candidate, $difficulty)) {
                    $puzzle = $candidate;
                    $filled--;
                }
            }
        }

        return new GeneratedBinairo(
            puzzle: $puzzle,
            solution: $solution,
            size: $size,
            difficulty: $difficulty,
            cluesCount: $filled,
        );
    }

    private function canCarve(BinairoGrid $candidate, Difficulty $difficulty): bool
    {
        if ($difficulty === Difficulty::Easy) {
            return $this->grader->isSolvableBasic($candidate);
        }

        return $this->solver->hasUniqueSolution($candidate);
    }

    private function isIdealMatch(BinairoDifficultyReport $report, Difficulty $difficulty): bool
    {
        return match ($difficulty) {
            Difficulty::Easy => $report->solvableBasic,
            Difficulty::Medium => ! $report->solvableBasic && $report->solvableWithoutGuessing && $report->backtracksNeeded === 0,
            Difficulty::Hard => ! $report->solvableBasic && ($report->backtracksNeeded >= 1 || $report->lookaheadSteps >= 3),
            Difficulty::Expert => ! $report->solvableBasic && ! $report->solvableWithoutGuessing && $report->backtracksNeeded >= 2,
        };
    }

    private function scoreCandidate(
        GeneratedBinairo $candidate,
        BinairoDifficultyReport $report,
        Difficulty $difficulty,
    ): int {
        return match ($difficulty) {
            Difficulty::Easy => ($report->solvableBasic ? 1000 : 0) + $candidate->cluesCount,
            Difficulty::Medium => (! $report->solvableBasic ? 500 : 0)
                + ($report->solvableWithoutGuessing ? 400 : 0)
                - ($report->backtracksNeeded * 100)
                - $candidate->cluesCount,
            Difficulty::Hard => (! $report->solvableBasic ? 500 : 0)
                + min(3, $report->backtracksNeeded) * 200
                + ($report->lookaheadSteps * 40)
                - $candidate->cluesCount,
            Difficulty::Expert => (! $report->solvableBasic ? 500 : 0)
                + (! $report->solvableWithoutGuessing ? 400 : 0)
                + ($report->backtracksNeeded * 250)
                + ($report->lookaheadSteps * 50)
                - ($candidate->cluesCount * 5),
        };
    }

    /**
     * Orders symmetric removal pairs; when breakingEasyClues is true, cells forming
     * immediate adjacent pairs or sandwiches are removed first so the puzzle isn't trivial.
     *
     * @return list<int>
     */
    private function orderedPairIndices(BinairoGrid $solution, BinairoSize $size, bool $breakingEasyClues, Randomizer $rng): array
    {
        $halfIndex = intdiv($size->totalCells(), 2) - 1;
        $indices = $rng->shuffle(range(0, $halfIndex));

        if (! $breakingEasyClues) {
            return $indices;
        }

        $n = $size->value;
        $cells = $solution->toFlatArray();

        usort($indices, static function (int $a, int $b) use ($cells, $n): int {
            $score = static function (int $idx) use ($cells, $n): int {
                $r = intdiv($idx, $n);
                $c = $idx % $n;
                $v = $cells[$idx];
                $neighbors = 0;

                if ($c > 0 && $cells[$idx - 1] === $v) {
                    $neighbors++;
                }
                if ($c + 1 < $n && $cells[$idx + 1] === $v) {
                    $neighbors++;
                }
                if ($r > 0 && $cells[$idx - $n] === $v) {
                    $neighbors++;
                }
                if ($r + 1 < $n && $cells[$idx + $n] === $v) {
                    $neighbors++;
                }

                return $neighbors;
            };

            return $score($b) <=> $score($a);
        });

        return $indices;
    }

    private function generateFullBoard(BinairoSize $size, Randomizer $rng): BinairoGrid
    {
        $n = $size->value;
        $half = $size->half();
        $validRows = $this->validRowsForSize($size);

        while (true) {
            $shuffled = $rng->shuffle($validRows);

            $rows = [];
            $usedRowKeys = [];
            $colZeros = array_fill(0, $n, 0);
            $colOnes = array_fill(0, $n, 0);

            if ($this->buildRows(0, $n, $half, $shuffled, $rows, $usedRowKeys, $colZeros, $colOnes)) {
                $flat = [];
                foreach ($rows as $row) {
                    foreach ($row as $val) {
                        $flat[] = $val;
                    }
                }
                $grid = BinairoGrid::fromFlatArray($flat, $size);
                if ($this->rules->isSolved($grid)) {
                    return $grid;
                }
            }
        }
    }

    /**
     * @param  list<list<int>>  $candidates
     * @param  list<list<int>>  $rows
     * @param  array<string, true>  $usedRowKeys
     * @param  list<int>  $colZeros
     * @param  list<int>  $colOnes
     */
    private function buildRows(
        int $rowIndex,
        int $n,
        int $half,
        array $candidates,
        array &$rows,
        array &$usedRowKeys,
        array &$colZeros,
        array &$colOnes,
    ): bool {
        if ($rowIndex === $n) {
            $colSignatures = [];
            for ($c = 0; $c < $n; $c++) {
                $sig = '';
                for ($r = 0; $r < $n; $r++) {
                    $sig .= (string) $rows[$r][$c];
                }
                if (isset($colSignatures[$sig])) {
                    return false;
                }
                $colSignatures[$sig] = true;
            }

            return true;
        }

        foreach ($candidates as $candidate) {
            $key = implode('', $candidate);
            if (isset($usedRowKeys[$key])) {
                continue;
            }

            $valid = true;
            for ($c = 0; $c < $n; $c++) {
                $val = $candidate[$c];
                if ($val === 0 && $colZeros[$c] >= $half) {
                    $valid = false;
                    break;
                }
                if ($val === 1 && $colOnes[$c] >= $half) {
                    $valid = false;
                    break;
                }
                if ($rowIndex >= 2 && $rows[$rowIndex - 1][$c] === $val && $rows[$rowIndex - 2][$c] === $val) {
                    $valid = false;
                    break;
                }
            }

            if (! $valid) {
                continue;
            }

            $rows[$rowIndex] = $candidate;
            $usedRowKeys[$key] = true;
            for ($c = 0; $c < $n; $c++) {
                if ($candidate[$c] === 0) {
                    $colZeros[$c]++;
                } else {
                    $colOnes[$c]++;
                }
            }

            if ($this->buildRows($rowIndex + 1, $n, $half, $candidates, $rows, $usedRowKeys, $colZeros, $colOnes)) {
                return true;
            }

            unset($rows[$rowIndex], $usedRowKeys[$key]);
            for ($c = 0; $c < $n; $c++) {
                if ($candidate[$c] === 0) {
                    $colZeros[$c]--;
                } else {
                    $colOnes[$c]--;
                }
            }
        }

        return false;
    }

    /**
     * @return list<list<int>>
     */
    private function validRowsForSize(BinairoSize $size): array
    {
        $n = $size->value;
        if (isset($this->validRowsCache[$n])) {
            return $this->validRowsCache[$n];
        }

        $half = $size->half();
        $rows = [];
        $current = [];

        $generate = function (int $pos, int $zeros, int $ones) use (&$generate, &$current, &$rows, $n, $half): void {
            if ($pos === $n) {
                $rows[] = $current;

                return;
            }

            foreach ([0, 1] as $digit) {
                if ($digit === 0 && $zeros >= $half) {
                    continue;
                }
                if ($digit === 1 && $ones >= $half) {
                    continue;
                }
                if ($pos >= 2 && $current[$pos - 1] === $digit && $current[$pos - 2] === $digit) {
                    continue;
                }

                $current[$pos] = $digit;
                $generate($pos + 1, $zeros + ($digit === 0 ? 1 : 0), $ones + ($digit === 1 ? 1 : 0));
            }
        };

        $generate(0, 0, 0);
        $this->validRowsCache[$n] = $rows;

        return $rows;
    }
}
