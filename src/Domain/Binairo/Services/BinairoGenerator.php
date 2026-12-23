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
    public function __construct(
        private readonly BinairoRules $rules = new BinairoRules,
        private readonly BinairoSolver $solver = new BinairoSolver,
        private readonly BinairoDifficultyGrader $grader = new BinairoDifficultyGrader,
    ) {}

    /**
     * Pass a SeededRandomizer to make the result reproducible.
     *
     * @param  float|null  $deadline  absolute deadline in microtime(true) seconds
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
            GenerationTimedOut::check($deadline);
            $candidate = $this->attemptGenerate($size, $difficulty, $rng, $deadline);
            $report = $this->grader->grade($candidate->puzzle, $deadline);
            GenerationTimedOut::check($deadline);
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

    private function attemptGenerate(BinairoSize $size, Difficulty $difficulty, Randomizer $rng, ?float $deadline): GeneratedBinairo
    {
        [$minClues, $maxClues] = $size->targetCluesRange($difficulty);
        $targetClues = $rng->int($minClues, $maxClues);

        $solution = $this->generateFullBoard($size, $rng, $deadline);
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

            if ($this->canCarve($candidate, $difficulty, $deadline)) {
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
                if ($this->canCarve($candidate, $difficulty, $deadline)) {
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

    private function canCarve(BinairoGrid $candidate, Difficulty $difficulty, ?float $deadline): bool
    {
        GenerationTimedOut::check($deadline);
        if ($difficulty === Difficulty::Easy) {
            return $this->grader->isSolvableBasic($candidate);
        }

        return $this->solver->hasUniqueSolution($candidate, $deadline);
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

    private function generateFullBoard(BinairoSize $size, Randomizer $rng, ?float $deadline): BinairoGrid
    {
        $n = $size->value;
        $half = $size->half();
        $validRows = $this->rules->validLines($size);

        while (true) {
            $candidates = $rng->shuffle(array_keys($validRows));
            $rows = [];
            $colOnes = array_fill(0, $n, 0);

            if ($this->buildRows($n, $half, $candidates, $rows, $colOnes, $deadline)) {
                $flat = [];
                foreach ($rows as $mask) {
                    array_push($flat, ...$validRows[$mask]);
                }
                $grid = BinairoGrid::fromFlatArray($flat, $size);
                if ($this->rules->isSolved($grid)) {
                    return $grid;
                }
            }
        }
    }

    /**
     * @param  list<int>  $candidates  Shuffled masks of valid rows.
     * @param  list<int>  $rows  Masks of the selected rows.
     * @param  list<int>  $colOnes
     */
    private function buildRows(
        int $n,
        int $half,
        array $candidates,
        array &$rows,
        array $colOnes,
        ?float $deadline,
    ): bool {
        GenerationTimedOut::check($deadline);
        $rowIndex = count($rows);
        if ($rowIndex === $n) {
            $colSignatures = [];
            for ($c = 0; $c < $n; $c++) {
                $sig = 0;
                foreach ($rows as $mask) {
                    $sig = ($sig << 1) | (($mask >> $c) & 1);
                }
                if (isset($colSignatures[$sig])) {
                    return false;
                }
                $colSignatures[$sig] = true;
            }

            return true;
        }

        // Compute vertical triplet and quota constraints once for all candidates at this depth.
        $mustBeZero = 0;
        $mustBeOne = 0;
        if ($rowIndex >= 2) {
            $last = $rows[$rowIndex - 1];
            $previous = $rows[$rowIndex - 2];
            $mustBeZero = $last & $previous;
            $mustBeOne = ~($last | $previous) & ((1 << $n) - 1);
        }
        foreach ($colOnes as $column => $ones) {
            if ($ones === $half) {
                $mustBeZero |= 1 << $column;
            } elseif ($rowIndex - $ones === $half) {
                $mustBeOne |= 1 << $column;
            }
        }

        foreach ($candidates as $mask) {
            if (($mask & $mustBeZero) !== 0 || ($mask & $mustBeOne) !== $mustBeOne || in_array($mask, $rows, true)) {
                continue;
            }

            $rows[] = $mask;
            $nextOnes = [];
            foreach ($colOnes as $column => $ones) {
                $nextOnes[] = $ones + (($mask >> $column) & 1);
            }

            if ($this->buildRows($n, $half, $candidates, $rows, $nextOnes, $deadline)) {
                return true;
            }

            array_pop($rows);
        }

        return false;
    }
}
