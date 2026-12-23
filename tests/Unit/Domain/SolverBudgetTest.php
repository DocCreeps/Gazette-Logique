<?php

use Domain\Binairo\Services\BinairoGenerator;
use Domain\Binairo\Services\BinairoSolver;
use Domain\Binairo\ValueObjects\BinairoGrid;
use Domain\Binairo\ValueObjects\BinairoSize;
use Domain\Binairo\ValueObjects\BinairoSolveStatus;
use Domain\Shared\Random\SeededRandomizer;
use Domain\Shared\ValueObjects\Difficulty;
use Domain\Sudoku\Services\SudokuSolver;
use Domain\Sudoku\ValueObjects\SolveStatus;
use Domain\Sudoku\ValueObjects\SudokuGrid;

test('a sudoku that needs more search than the budget is reported as too complex', function () {
    // Minimal 17-clue style grid: needs real backtracking, so a 3-node budget cannot finish it.
    $hard = SudokuGrid::fromString('000000010400000000020000000000050407008000300001090000300400200050100000000806000');

    $result = (new SudokuSolver(maxNodes: 3))->solve($hard);

    expect($result->status)->toBe(SolveStatus::TooComplex)
        ->and($result->solution)->toBeNull();
});

test('the default budget still solves hard grids', function () {
    $hard = SudokuGrid::fromString('000000010400000000020000000000050407008000300001090000300400200050100000000806000');

    expect((new SudokuSolver)->solve($hard)->status)->toBe(SolveStatus::Unique);
});

test('a binairo grid is reported as too complex when the budget is exhausted', function () {
    $empty = BinairoGrid::fromString(str_repeat('.', 100), BinairoSize::Ten);

    expect((new BinairoSolver(maxNodes: 2))->solve($empty)->status)->toBe(BinairoSolveStatus::TooComplex);
});

/** A 17-clue grid with many solutions that makes a backtracking solver burn its whole default budget (about 1.5 s). */
function craftedSudoku(): SudokuGrid
{
    return SudokuGrid::fromString(strtr('.....6....59.....82....8....45........3........6..3.54...325..6..................', '.', '0'));
}

test('a call can lower the node budget of a solver but never raise it', function () {
    $hard = SudokuGrid::fromString('000000010400000000020000000000050407008000300001090000300400200050100000000806000');
    $empty = BinairoGrid::fromString(str_repeat('.', 100), BinairoSize::Ten);

    expect((new SudokuSolver)->solve($hard, maxNodes: 3)->status)->toBe(SolveStatus::TooComplex)
        ->and((new SudokuSolver(maxNodes: 3))->solve($hard, maxNodes: 1_000_000)->status)->toBe(SolveStatus::TooComplex)
        ->and((new BinairoSolver)->solve($empty, maxNodes: 2)->status)->toBe(BinairoSolveStatus::TooComplex)
        ->and((new BinairoSolver(maxNodes: 2))->solve($empty, maxNodes: 1_000_000)->status)->toBe(BinairoSolveStatus::TooComplex);
});

test('the visitor limits still solve the hardest published sudokus', function (string $grid) {
    expect((new SudokuSolver)->solveUserGrid(SudokuGrid::fromString($grid))->status)->toBe(SolveStatus::Unique);
})->with([
    'Platinum Blonde' => '000000012000000003002300400001800005060070800000009000008500000900040500470006000',
    'Arto Inkala' => '800000000003600000070090200050007000000045700000100030001000068008500010090000400',
    'Golden Nugget' => '000000039000001005003050800008090006070002000100400000009080050020000600400700000',
]);

test('a crafted sudoku is cut off by the visitor limits instead of burning the default budget', function () {
    expect((new SudokuSolver)->solveUserGrid(craftedSudoku())->status)->toBe(SolveStatus::TooComplex);
});

test('a search that runs past its deadline is abandoned as too complex', function () {
    $sparse = BinairoGrid::fromString('.....0....................1.......................................0....................1......................0...........0..............1..1...', BinairoSize::Twelve);

    expect((new SudokuSolver)->solve(craftedSudoku(), deadline: microtime(true) - 1)->status)->toBe(SolveStatus::TooComplex)
        ->and((new BinairoSolver)->solve($sparse, deadline: microtime(true) - 1)->status)->toBe(BinairoSolveStatus::TooComplex);
});

test('the visitor limits still solve the hardest generated binairo grids', function () {
    $generated = (new BinairoGenerator)->generate(BinairoSize::Twelve, Difficulty::Expert, new SeededRandomizer('t:2:12:expert'), microtime(true) + 6);

    expect($generated->puzzle->toString())->toBe('...0.....1.1......11.1......0......1....1...0...........0..0............0....1..0...0..............0...11...0.....11..1.0.100.1.......1.0..11.0.')
        ->and((new BinairoSolver)->solveUserGrid($generated->puzzle)->status)->toBe(BinairoSolveStatus::Unique);
})->group('slow');
