<?php

use Domain\Sudoku\Services\SudokuRules;
use Domain\Sudoku\ValueObjects\Coordinate;
use Domain\Sudoku\ValueObjects\SudokuGrid;

beforeEach(function () {
    $this->rules = new SudokuRules;
});

test('valid partial grid has no conflicts', function () {
    $grid = SudokuGrid::fromString(
        '530070000600195000098000060800060003400803001700020006060000280000419005000080079'
    );

    expect($this->rules->hasConflicts($grid))->toBeFalse()
        ->and($this->rules->conflictsFor($grid))->toBe([])
        ->and($this->rules->isSolved($grid))->toBeFalse();
});

test('detects row, column, and box conflicts', function () {
    // Row conflict at (0,0) & (0,1), Col conflict at (0,0) & (1,0), Box conflict at (4,4) & (5,5)
    $grid = SudokuGrid::empty()
        ->withCell(new Coordinate(0, 0), 5)
        ->withCell(new Coordinate(0, 1), 5)
        ->withCell(new Coordinate(1, 0), 5)
        ->withCell(new Coordinate(4, 4), 7)
        ->withCell(new Coordinate(5, 5), 7);

    expect($this->rules->hasConflicts($grid))->toBeTrue()
        ->and($this->rules->conflictsFor($grid))->toBe([0, 1, 9, 40, 50]);
});

test('computes valid candidates for an empty cell', function () {
    $grid = SudokuGrid::fromString(
        '530070000600195000098000060800060003400803001700020006060000280000419005000080079'
    );

    // Cell (0,2): row has 5,3,7; col has 8; box 0 has 5,3,6,9,8 => remaining: 1,2,4
    $candidates = $this->rules->candidatesFor($grid, new Coordinate(0, 2));

    expect($candidates)->toBe([1, 2, 4]);
    expect($this->rules->candidatesFor($grid, new Coordinate(0, 0)))->toBe([]);
});

test('recognizes a completely and validly solved grid', function () {
    $solved = SudokuGrid::fromString(
        '534678912672195348198342567859761423426853791713924856961537284287419635345286179'
    );

    expect($this->rules->isSolved($solved))->toBeTrue()
        ->and($this->rules->hasConflicts($solved))->toBeFalse();
});
