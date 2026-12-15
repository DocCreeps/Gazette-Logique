<?php

declare(strict_types=1);

namespace Domain\Sudoku\Services;

use Domain\Shared\Random\Randomizer;
use Domain\Shared\Random\SecureRandomizer;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Sudoku\Data\SudokuBases;
use Domain\Sudoku\ValueObjects\GeneratedSudoku;
use Domain\Sudoku\ValueObjects\SudokuGrid;

/**
 * An unlimited supply of numbered Sudoku grids, computed instantly: grid n°N of a difficulty is a curated base grid
 * (picked by N) put through a random symmetry (also drawn from N). No generation, no storage, fully reproducible.
 */
final class SudokuPuzzleLibrary
{
    /**
     * @param  array<string, list<array{0: string, 1: string}>>  $bases  difficulty => [[puzzle, solution], …]
     */
    public function __construct(
        private readonly array $bases = SudokuBases::ALL,
        private readonly SudokuPuzzleTransformer $transformer = new SudokuPuzzleTransformer,
    ) {}

    public function forNumber(Difficulty $difficulty, int $number): GeneratedSudoku
    {
        $reference = GridReference::sudoku($difficulty, $number);
        $rng = $reference->randomizer();

        $pool = $this->bases[$difficulty->value];
        [$basePuzzle, $baseSolution] = $pool[$rng->int(0, count($pool) - 1)];

        [$puzzle, $solution] = $this->transformer->transform(
            SudokuGrid::fromString($basePuzzle),
            SudokuGrid::fromString($baseSolution),
            $rng,
        );

        return new GeneratedSudoku($puzzle, $solution, $difficulty, $puzzle->filledCount(), $reference->number);
    }

    public function random(Difficulty $difficulty, ?Randomizer $rng = null): GeneratedSudoku
    {
        return $this->forNumber($difficulty, ($rng ?? new SecureRandomizer)->int(1, GridReference::MAX_NUMBER));
    }
}
