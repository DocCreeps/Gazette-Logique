<?php

declare(strict_types=1);

namespace Domain\Binairo\Services;

use Domain\Binairo\ValueObjects\BinairoCoordinate;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoHint;
use Domain\Binairo\ValueObjects\BinairoHintTechnique;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;

/**
 * Finds the next human-understandable Binairo move with a French explanation.
 */
final class BinairoHintFinder
{
    public function __construct(
        private readonly BinairoRules $rules = new BinairoRules,
        private readonly BinairoSolver $solver = new BinairoSolver,
    ) {}

    public function findHint(BinairoGrid $grid): ?BinairoHint
    {
        if ($grid->isComplete() || $this->rules->hasConflicts($grid)) {
            return null;
        }

        $solveResult = $this->solver->solveUserGrid($grid);
        if ($solveResult->status === BinairoSolveStatus::Unsolvable || $solveResult->solution === null) {
            return null;
        }

        return $this->findAdjacentPair($grid)
            ?? $this->findSandwich($grid)
            ?? $this->findQuotaCompletion($grid)
            ?? $this->fallbackDeduction($grid, $solveResult->solution);
    }

    private function findAdjacentPair(BinairoGrid $grid): ?BinairoHint
    {
        $n = $grid->size->value;
        $cells = $grid->toFlatArray();

        for ($line = 0; $line < $n; $line++) {
            foreach ([true, false] as $isRow) {
                for ($pos = 0; $pos < $n - 1; $pos++) {
                    $idxA = $this->lineIndex($line, $pos, $n, $isRow);
                    $idxB = $this->lineIndex($line, $pos + 1, $n, $isRow);
                    $val = $cells[$idxA];

                    if ($val === BinairoGrid::EMPTY || $val !== $cells[$idxB]) {
                        continue;
                    }

                    $opposite = 1 - $val;
                    $coordA = BinairoCoordinate::fromIndex($idxA, $grid->size);
                    $coordB = BinairoCoordinate::fromIndex($idxB, $grid->size);

                    if ($pos + 2 < $n) {
                        $idxNext = $this->lineIndex($line, $pos + 2, $n, $isRow);
                        if ($cells[$idxNext] === BinairoGrid::EMPTY) {
                            $target = BinairoCoordinate::fromIndex($idxNext, $grid->size);

                            return new BinairoHint(
                                coordinate: $target,
                                digit: $opposite,
                                technique: BinairoHintTechnique::AdjacentPair,
                                explanation: sprintf(
                                    'Deux %d sont déjà côte à côte en %s et %s : la case %s doit donc valoir %d pour éviter un triplet.',
                                    $val,
                                    $coordA->label(),
                                    $coordB->label(),
                                    $target->label(),
                                    $opposite,
                                ),
                                highlightCoordinates: [$coordA, $coordB, $target],
                            );
                        }
                    }

                    if ($pos - 1 >= 0) {
                        $idxPrev = $this->lineIndex($line, $pos - 1, $n, $isRow);
                        if ($cells[$idxPrev] === BinairoGrid::EMPTY) {
                            $target = BinairoCoordinate::fromIndex($idxPrev, $grid->size);

                            return new BinairoHint(
                                coordinate: $target,
                                digit: $opposite,
                                technique: BinairoHintTechnique::AdjacentPair,
                                explanation: sprintf(
                                    'Deux %d sont déjà côte à côte en %s et %s : la case %s doit donc valoir %d pour éviter un triplet.',
                                    $val,
                                    $coordA->label(),
                                    $coordB->label(),
                                    $target->label(),
                                    $opposite,
                                ),
                                highlightCoordinates: [$coordA, $coordB, $target],
                            );
                        }
                    }
                }
            }
        }

        return null;
    }

    private function findSandwich(BinairoGrid $grid): ?BinairoHint
    {
        $n = $grid->size->value;
        $cells = $grid->toFlatArray();

        for ($line = 0; $line < $n; $line++) {
            foreach ([true, false] as $isRow) {
                for ($pos = 0; $pos < $n - 2; $pos++) {
                    $idxA = $this->lineIndex($line, $pos, $n, $isRow);
                    $idxMid = $this->lineIndex($line, $pos + 1, $n, $isRow);
                    $idxB = $this->lineIndex($line, $pos + 2, $n, $isRow);

                    if ($cells[$idxMid] !== BinairoGrid::EMPTY) {
                        continue;
                    }

                    $val = $cells[$idxA];
                    if ($val !== BinairoGrid::EMPTY && $val === $cells[$idxB]) {
                        $opposite = 1 - $val;
                        $coordA = BinairoCoordinate::fromIndex($idxA, $grid->size);
                        $coordB = BinairoCoordinate::fromIndex($idxB, $grid->size);
                        $target = BinairoCoordinate::fromIndex($idxMid, $grid->size);

                        return new BinairoHint(
                            coordinate: $target,
                            digit: $opposite,
                            technique: BinairoHintTechnique::Sandwich,
                            explanation: sprintf(
                                'La case %s est encadrée par deux %d (%s et %s) : elle doit impérativement valoir %d.',
                                $target->label(),
                                $val,
                                $coordA->label(),
                                $coordB->label(),
                                $opposite,
                            ),
                            highlightCoordinates: [$coordA, $coordB, $target],
                        );
                    }
                }
            }
        }

        return null;
    }

    private function findQuotaCompletion(BinairoGrid $grid): ?BinairoHint
    {
        $n = $grid->size->value;
        $half = $grid->size->half();
        $cells = $grid->toFlatArray();

        for ($line = 0; $line < $n; $line++) {
            foreach ([true, false] as $isRow) {
                $zeros = 0;
                $ones = 0;
                $lineCoords = [];
                $firstEmpty = null;

                for ($pos = 0; $pos < $n; $pos++) {
                    $idx = $this->lineIndex($line, $pos, $n, $isRow);
                    $coord = BinairoCoordinate::fromIndex($idx, $grid->size);
                    $lineCoords[] = $coord;

                    if ($cells[$idx] === 0) {
                        $zeros++;
                    } elseif ($cells[$idx] === 1) {
                        $ones++;
                    } elseif ($firstEmpty === null) {
                        $firstEmpty = $coord;
                    }
                }

                if ($firstEmpty === null) {
                    continue;
                }

                if ($zeros === $half || $ones === $half) {
                    $completedDigit = $zeros === $half ? 0 : 1;
                    $missingDigit = 1 - $completedDigit;
                    $unitLabel = $isRow ? sprintf('la ligne %d', $line + 1) : sprintf('la colonne %d', $line + 1);

                    return new BinairoHint(
                        coordinate: $firstEmpty,
                        digit: $missingDigit,
                        technique: BinairoHintTechnique::LineQuota,
                        explanation: sprintf(
                            '%s contient déjà ses %d chiffres %d : la case %s doit donc valoir %d.',
                            ucfirst($unitLabel),
                            $half,
                            $completedDigit,
                            $firstEmpty->label(),
                            $missingDigit,
                        ),
                        highlightCoordinates: $lineCoords,
                    );
                }
            }
        }

        return null;
    }

    private function fallbackDeduction(BinairoGrid $grid, BinairoGrid $solution): BinairoHint
    {
        $cells = $grid->toFlatArray();
        $total = $grid->size->totalCells();

        for ($i = 0; $i < $total; $i++) {
            if ($cells[$i] === BinairoGrid::EMPTY) {
                $target = BinairoCoordinate::fromIndex($i, $grid->size);
                $digit = $solution->get($target);

                return new BinairoHint(
                    coordinate: $target,
                    digit: $digit,
                    technique: BinairoHintTechnique::LogicalDeduction,
                    explanation: sprintf(
                        'Par déduction globale sur l’unicité et l’équilibre de la grille, la case %s vaut %d.',
                        $target->label(),
                        $digit,
                    ),
                    highlightCoordinates: [$target],
                );
            }
        }

        return new BinairoHint(
            coordinate: BinairoCoordinate::fromIndex(0, $grid->size),
            digit: $solution->get(BinairoCoordinate::fromIndex(0, $grid->size)),
            technique: BinairoHintTechnique::LogicalDeduction,
            explanation: 'Déduction globale.',
        );
    }

    private function lineIndex(int $line, int $pos, int $n, bool $isRow): int
    {
        return $isRow ? ($line * $n + $pos) : ($pos * $n + $line);
    }
}
