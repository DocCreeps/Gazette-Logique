<?php

declare(strict_types=1);

namespace Domain\Sudoku\Services;

use Domain\Sudoku\ValueObjects\Coordinate;
use Domain\Sudoku\ValueObjects\HintTechnique;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;
use Domain\Sudoku\ValueObjects\SudokuHint;

/**
 * Identifies the next logical Sudoku step with a human-readable explanation.
 */
final class HumanHintFinder
{
    public function __construct(
        private readonly SudokuRules $rules = new SudokuRules,
        private readonly SudokuSolver $solver = new SudokuSolver,
    ) {}

    public function findHint(SudokuGrid $grid): ?SudokuHint
    {
        if ($grid->isComplete() || $this->rules->hasConflicts($grid)) {
            return null;
        }

        $solveResult = $this->solver->solve($grid);
        if ($solveResult->status === SolveStatus::Unsolvable || $solveResult->solution === null) {
            return null;
        }

        $candidatesMap = $this->buildCandidatesMap($grid);

        if ($hint = $this->findNakedSingle($candidatesMap)) {
            return $hint;
        }

        if ($hint = $this->findHiddenSingle($candidatesMap)) {
            return $hint;
        }

        if ($hint = $this->findNakedPairForcedSingle($candidatesMap)) {
            return $hint;
        }

        return $this->fallbackLogicalDeduction($grid, $candidatesMap, $solveResult->solution);
    }

    public function isSolvableWithSinglesOnly(SudokuGrid $grid): bool
    {
        $current = $grid;

        while (! $current->isComplete()) {
            $candidatesMap = $this->buildCandidatesMap($current);
            $hint = $this->findNakedSingle($candidatesMap) ?? $this->findHiddenSingle($candidatesMap);

            if ($hint === null) {
                return false;
            }

            $current = $current->withCell($hint->coordinate, $hint->digit);
        }

        return $this->rules->isSolved($current);
    }

    /**
     * @return array<int, list<int>>
     */
    private function buildCandidatesMap(SudokuGrid $grid): array
    {
        $map = [];
        foreach ($grid->emptyCoordinates() as $coord) {
            $map[$coord->toIndex()] = $this->rules->candidatesFor($grid, $coord);
        }

        return $map;
    }

    /**
     * @param  array<int, list<int>>  $candidatesMap
     */
    private function findNakedSingle(array $candidatesMap): ?SudokuHint
    {
        foreach ($candidatesMap as $index => $candidates) {
            if (count($candidates) === 1) {
                $coord = Coordinate::fromIndex($index);
                $digit = $candidates[0];

                return new SudokuHint(
                    coordinate: $coord,
                    digit: $digit,
                    technique: HintTechnique::NakedSingle,
                    explanation: sprintf(
                        'La case %s n’accepte que le chiffre %d : tous les autres chiffres sont déjà présents sur sa ligne, sa colonne ou son bloc.',
                        $coord->label(),
                        $digit,
                    ),
                    highlightCoordinates: [$coord],
                );
            }
        }

        return null;
    }

    /**
     * @param  array<int, list<int>>  $candidatesMap
     */
    private function findHiddenSingle(array $candidatesMap): ?SudokuHint
    {
        foreach ($this->allUnits() as [$unitLabel, $coords]) {
            for ($digit = 1; $digit <= 9; $digit++) {
                $possibleCoords = [];
                foreach ($coords as $coord) {
                    $idx = $coord->toIndex();
                    if (isset($candidatesMap[$idx]) && in_array($digit, $candidatesMap[$idx], true)) {
                        $possibleCoords[] = $coord;
                    }
                }

                if (count($possibleCoords) === 1) {
                    $target = $possibleCoords[0];

                    return new SudokuHint(
                        coordinate: $target,
                        digit: $digit,
                        technique: HintTechnique::HiddenSingle,
                        explanation: sprintf(
                            'Dans %s, le chiffre %d ne peut être placé que dans la case %s.',
                            $unitLabel,
                            $digit,
                            $target->label(),
                        ),
                        highlightCoordinates: $coords,
                    );
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, list<int>>  $candidatesMap
     */
    private function findNakedPairForcedSingle(array $candidatesMap): ?SudokuHint
    {
        foreach ($this->allUnits() as [$unitLabel, $coords]) {
            $pairs = [];
            foreach ($coords as $coord) {
                $idx = $coord->toIndex();
                if (isset($candidatesMap[$idx]) && count($candidatesMap[$idx]) === 2) {
                    $key = implode(',', $candidatesMap[$idx]);
                    $pairs[$key][] = $coord;
                }
            }

            foreach ($pairs as $pairKey => $pairCoords) {
                if (count($pairCoords) !== 2) {
                    continue;
                }

                $pairDigits = array_map('intval', explode(',', $pairKey));
                $pairIndices = [$pairCoords[0]->toIndex(), $pairCoords[1]->toIndex()];

                foreach ($coords as $peer) {
                    $peerIdx = $peer->toIndex();
                    if (in_array($peerIdx, $pairIndices, true) || ! isset($candidatesMap[$peerIdx])) {
                        continue;
                    }

                    $remaining = array_values(array_diff($candidatesMap[$peerIdx], $pairDigits));
                    if (count($remaining) === 1 && count($candidatesMap[$peerIdx]) > 1) {
                        $digit = $remaining[0];

                        return new SudokuHint(
                            coordinate: $peer,
                            digit: $digit,
                            technique: HintTechnique::NakedPair,
                            explanation: sprintf(
                                'Dans %s, les cases %s et %s forment une paire nue {%d, %d}, ce qui élimine ces candidats et force %d en %s.',
                                $unitLabel,
                                $pairCoords[0]->label(),
                                $pairCoords[1]->label(),
                                $pairDigits[0],
                                $pairDigits[1],
                                $digit,
                                $peer->label(),
                            ),
                            highlightCoordinates: [$pairCoords[0], $pairCoords[1], $peer],
                        );
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, list<int>>  $candidatesMap
     */
    private function fallbackLogicalDeduction(
        SudokuGrid $grid,
        array $candidatesMap,
        SudokuGrid $solution,
    ): SudokuHint {
        $bestCoord = $grid->emptyCoordinates()[0];
        $bestCount = 10;

        foreach ($candidatesMap as $index => $candidates) {
            if (count($candidates) < $bestCount) {
                $bestCount = count($candidates);
                $bestCoord = Coordinate::fromIndex($index);
            }
        }

        $digit = $solution->get($bestCoord);

        return new SudokuHint(
            coordinate: $bestCoord,
            digit: $digit,
            technique: HintTechnique::LogicalDeduction,
            explanation: sprintf(
                'Par déduction globale sur la grille, la case %s doit contenir le chiffre %d.',
                $bestCoord->label(),
                $digit,
            ),
            highlightCoordinates: [$bestCoord],
        );
    }

    /**
     * @return list<array{0: string, 1: list<Coordinate>}>
     */
    private function allUnits(): array
    {
        $units = [];

        for ($i = 0; $i < 9; $i++) {
            $units[] = [sprintf('la ligne %d', $i + 1), Coordinate::rowCoordinates($i)];
            $units[] = [sprintf('la colonne %d', $i + 1), Coordinate::colCoordinates($i)];
            $units[] = [sprintf('le bloc %d', $i + 1), Coordinate::boxCoordinates($i)];
        }

        return $units;
    }
}
