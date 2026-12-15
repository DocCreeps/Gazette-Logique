<?php

use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;
use Domain\Shared\Exceptions\GenerationTimedOut;
use Domain\Shared\Random\SeededRandomizer;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Shared\ValueObjects\GridReference;
use Domain\Sudoku\Data\SudokuBases;
use Domain\Sudoku\Services\HumanHintFinder;
use Domain\Sudoku\Services\SudokuPuzzleLibrary;
use Domain\Sudoku\Services\SudokuPuzzleTransformer;
use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;

// ---------------------------------------------------------------- references

test('grid references round-trip and reject anything else', function () {
    expect(GridReference::sudoku(Difficulty::Hard, 48213)->toString())->toBe('hard-48213')
        ->and(GridReference::binairo(BinairoSize::Six, Difficulty::Easy, 123)->toString())->toBe('6-easy-123')
        ->and(GridReference::parseSudoku('hard-48213')?->number)->toBe(48213)
        ->and(GridReference::parseBinairo('12-expert-7')?->size)->toBe(BinairoSize::Twelve);

    foreach (['', 'hard', 'hard-0', 'hard-01', 'hard--5', 'hard-1000000000', 'HARD-5', 'insane-5', 'hard-5-extra', '../hard-5', 'hard-5%0A'] as $bad) {
        expect(GridReference::parseSudoku($bad))->toBeNull($bad);
    }
    foreach (['6-easy', '7-easy-5', '6-easy-0', 'easy-5', '6-easy-5x'] as $bad) {
        expect(GridReference::parseBinairo($bad))->toBeNull($bad);
    }
});

test('numbers are clamped into the valid range', function () {
    expect(GridReference::sudoku(Difficulty::Easy, -5)->number)->toBe(1)
        ->and(GridReference::sudoku(Difficulty::Easy, PHP_INT_MAX)->number)->toBe(GridReference::MAX_NUMBER);
});

test('the seed key separates games, sizes, difficulties and numbers', function () {
    $keys = [
        GridReference::sudoku(Difficulty::Easy, 5)->seedKey(),
        GridReference::sudoku(Difficulty::Hard, 5)->seedKey(),
        GridReference::sudoku(Difficulty::Easy, 6)->seedKey(),
        GridReference::binairo(BinairoSize::Six, Difficulty::Easy, 5)->seedKey(),
        GridReference::binairo(BinairoSize::Eight, Difficulty::Easy, 5)->seedKey(),
    ];

    expect(array_unique($keys))->toHaveCount(5);
});

// ---------------------------------------------------------------- sudoku library

test('every base grid is valid, uniquely solvable and calibrated for its difficulty', function () {
    $solver = new SudokuSolver;
    $hints = new HumanHintFinder;

    expect(array_keys(SudokuBases::ALL))->toBe(['easy', 'medium', 'hard', 'expert']);

    foreach (SudokuBases::ALL as $difficulty => $grids) {
        expect(count($grids))->toBeGreaterThanOrEqual(20);
        foreach ($grids as [$puzzle, $solution]) {
            $result = $solver->solve(SudokuGrid::fromString($puzzle));
            expect($result->status)->toBe(SolveStatus::Unique)
                ->and($result->solution->toString())->toBe($solution);

            $singlesOnly = $hints->isSolvableWithSinglesOnly(SudokuGrid::fromString($puzzle));
            if ($difficulty === 'easy') {
                expect($singlesOnly)->toBeTrue();
            }
            if ($difficulty === 'expert') {
                expect($singlesOnly)->toBeFalse();
            }
        }
    }
});

test('a transformed grid keeps a unique solution, its clue count and its difficulty', function () {
    $solver = new SudokuSolver;
    $rules = new SudokuRules;
    $hints = new HumanHintFinder;
    $transformer = new SudokuPuzzleTransformer;

    foreach (['easy', 'expert'] as $difficulty) {
        [$basePuzzle, $baseSolution] = SudokuBases::ALL[$difficulty][0];
        $base = SudokuGrid::fromString($basePuzzle);

        foreach (range(1, 15) as $n) {
            [$puzzle, $solution] = $transformer->transform($base, SudokuGrid::fromString($baseSolution), new SeededRandomizer("t$n"));

            $result = $solver->solve($puzzle);
            expect($result->status)->toBe(SolveStatus::Unique)
                ->and($result->solution->toString())->toBe($solution->toString())
                ->and($solution->isComplete())->toBeTrue()
                ->and($rules->hasConflicts($solution))->toBeFalse()
                ->and($puzzle->filledCount())->toBe($base->filledCount())
                ->and($hints->isSolvableWithSinglesOnly($puzzle))->toBe($hints->isSolvableWithSinglesOnly($base));
        }
    }
});

test('transformations differ from one seed to the next', function () {
    $transformer = new SudokuPuzzleTransformer;
    [$p, $s] = SudokuBases::ALL['medium'][0];
    $seen = [];

    foreach (range(1, 20) as $n) {
        $seen[$transformer->transform(SudokuGrid::fromString($p), SudokuGrid::fromString($s), new SeededRandomizer("v$n"))[0]->toString()] = true;
    }

    expect($seen)->toHaveCount(20);
});

test('grid n°N is the same grid forever, and different from n°N+1', function () {
    $library = new SudokuPuzzleLibrary;

    $a = $library->forNumber(Difficulty::Hard, 48213);
    $b = (new SudokuPuzzleLibrary)->forNumber(Difficulty::Hard, 48213);

    expect($a->puzzle->toString())->toBe($b->puzzle->toString())
        ->and($a->number)->toBe(48213)
        ->and($library->forNumber(Difficulty::Hard, 48214)->puzzle->toString())->not->toBe($a->puzzle->toString())
        ->and($library->forNumber(Difficulty::Easy, 48213)->puzzle->toString())->not->toBe($a->puzzle->toString());
});

test('the numbering is frozen: these numbers must keep giving these grids', function () {
    $grid = (new SudokuPuzzleLibrary)->forNumber(Difficulty::Hard, 48213);

    // If this fails the generation changed: bump GridReference::VERSION (old links would otherwise change meaning).
    expect($grid->puzzle->toString())->toBe('900050001000900340080040700400002000001400060090070020006300007020000036005006400')
        ->and($grid->solution->toString())->toBe('934257681567981342182643759458162973271439865693578124846395217729814536315726498');
});

test('any number yields a valid uniquely solvable grid at every difficulty', function () {
    $library = new SudokuPuzzleLibrary;
    $solver = new SudokuSolver;

    foreach (Difficulty::cases() as $difficulty) {
        foreach ([1, 7, 123456, 999999999] as $number) {
            $game = $library->forNumber($difficulty, $number);
            $result = $solver->solve($game->puzzle);

            expect($result->status)->toBe(SolveStatus::Unique)
                ->and($result->solution->toString())->toBe($game->solution->toString());
        }
    }
});

test('random library grids carry a number that reproduces them', function () {
    $library = new SudokuPuzzleLibrary;
    $game = $library->random(Difficulty::Medium);

    expect($game->number)->toBeGreaterThanOrEqual(1)
        ->and($library->forNumber(Difficulty::Medium, $game->number)->puzzle->toString())->toBe($game->puzzle->toString());
});

// ---------------------------------------------------------------- seeded generation

test('a seeded binairo generation is reproducible and solvable', function (BinairoSize $size, Difficulty $difficulty) {
    $reference = GridReference::binairo($size, $difficulty, 123);

    $a = (new BinairoGenerator)->generate($size, $difficulty, $reference->randomizer());
    $b = (new BinairoGenerator)->generate($size, $difficulty, $reference->randomizer());

    expect($a->puzzle->toString())->toBe($b->puzzle->toString())
        ->and($a->solution->toString())->toBe($b->solution->toString())
        ->and((new BinairoSolver)->solve($a->puzzle)->status)->toBe(BinairoSolveStatus::Unique);
})->with([
    '6 easy' => [BinairoSize::Six, Difficulty::Easy],
    '8 hard' => [BinairoSize::Eight, Difficulty::Hard],
    '10 medium' => [BinairoSize::Ten, Difficulty::Medium],
]);

test('the binairo numbering is frozen too', function () {
    $reference = GridReference::binairo(BinairoSize::Six, Difficulty::Easy, 123);
    $game = (new BinairoGenerator)->generate(BinairoSize::Six, Difficulty::Easy, $reference->randomizer());

    expect($game->puzzle->toString())->toBe('0..1....1.10.10..00..00.10.1....0..1')
        ->and($game->solution->toString())->toBe('001101101010110100011001100110010011');
});

test('a generation past its deadline fails instead of returning something else', function () {
    expect(fn () => (new BinairoGenerator)->generate(BinairoSize::Six, Difficulty::Easy, new SeededRandomizer('d'), microtime(true) - 1))
        ->toThrow(GenerationTimedOut::class);

    // a comfortable deadline gives exactly the grid an unlimited run gives
    $limited = (new BinairoGenerator)->generate(BinairoSize::Six, Difficulty::Easy, new SeededRandomizer('d'), microtime(true) + 60);
    $unlimited = (new BinairoGenerator)->generate(BinairoSize::Six, Difficulty::Easy, new SeededRandomizer('d'));
    expect($limited->puzzle->toString())->toBe($unlimited->puzzle->toString());
});
